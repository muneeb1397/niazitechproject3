const { chromium } = require('playwright');
const BASE = process.env.BASE;
const res = [];
async function go(pg, url) { let r; for (let i = 0; i < 15; i++) { r = await pg.goto(BASE + url, { waitUntil: 'load' }); if (r.status() === 200) break; } return r; }
const ok = (n, c, x) => { res.push([c ? 'PASS' : 'FAIL', n, x || '']); console.log(c ? 'PASS' : 'FAIL', n, x || ''); };
const mails = async (p) => (await (await p.request.get(BASE + '/?rest_route=/olympia-test/v1/mails')).json()).map(m => m.to + ' | ' + m.subject);
(async () => {
  const br = await chromium.launch();
  const ctx = await br.newContext({ viewport: { width: 375, height: 800 } });
  const p = await ctx.newPage(); global.__p = p;
  const errs = []; p.on('pageerror', e => errs.push(e.message));
  for (let i = 0; i < 12; i++) { const r = await p.goto(BASE + '/book/'); if (r.status() === 200) break; }
  // 375px overflow on key pages
  for (const u of ['/', '/book/', '/services/', '/about/', '/contact/', '/terms/']) {
    await go(p, u);
    const w = await p.evaluate(() => [document.documentElement.scrollWidth, innerWidth]);
    ok('375px no horizontal scroll ' + u, w[0] <= w[1], w.join('/'));
  }
  await go(p, '/');
  ok('home has no placeholder how image', (await p.locator('#how-it-works .media').count()) === 0);
  ok('home hero says pay after clean (stripe off)', (await p.locator('.hero__points').innerText()).includes('Pay after the clean'));
  // preselect
  await go(p, '/book/?service=deep-clean');
  const svcs = await p.evaluate(() => window.OlympiaBooking.services.map(s => s.key));
  console.log('services', svcs);
  const key = svcs.find(k => /deep/.test(k)) || svcs[1];
  await go(p, '/book/?service=' + key);
  ok('?service= preselects', (await p.locator('.ob-card.is-on').first().innerText()).toLowerCase().includes('deep'));
  // full flow, mobile
  for (let i = 0; i < 12; i++) { const r = await go(p, '/book/?service=' + key); if (r.status() === 200) break; }
  const next = async () => { await p.locator('.ob-next').click({ timeout: 8000 }); };
  await next(); // hours
  await next(); // freq needs pick
  await p.locator('.ob-cards .ob-card').first().click(); await next();
  await p.fill('#ob-area', '2000'); await p.waitForTimeout(1200);
  ok('out of area message', (await p.locator('.ob-msg.bad').innerText()).includes('do not currently service'));
  ok('Next disabled for bad area', await p.locator('.ob-next').isDisabled());
  await p.fill('#ob-area', '3000'); await p.waitForSelector('.ob-msg.ok'); await next();
  await p.locator('.ob-day:not([disabled])').first().click();
  await p.waitForSelector('.ob-slot:not([disabled])'); await p.locator('.ob-slot:not([disabled])').first().click(); await next();
  await next(); // extras
  await p.fill('#ob-name', 'Browser Tester'); await p.fill('#ob-phone', '0400111222'); await p.fill('#ob-email', 'bt@example.com'); await p.fill('#ob-address', '1 Test St');
  await next();
  ok('review shows pay after', (await p.locator('#olympia-booking-app').innerText()).includes('Pay after the clean'));
  await p.screenshot({ path: '.pw/review-375.png', fullPage: true });
  await p.getByRole('button', { name: 'Confirm booking' }).click();
  await p.waitForFunction(() => /OLY-\d+/.test(document.body.innerText), null, { timeout: 20000 }).catch(() => {});
  const txt = await p.locator('#olympia-booking-app').innerText();
  ok('booking confirmation with reference', /OLY-\d+/.test(txt), txt.slice(0, 120).replace(/\n/g, ' '));
  const m1 = await mails(p);
  ok('customer + owner emails', m1.length === 2 && m1.some(m => m.startsWith('bt@example.com')), JSON.stringify(m1));
  // contact form
  await go(p, '/contact/');
  await p.waitForTimeout(3500);
  await p.fill('#oc-name', 'C Tester'); await p.fill('#oc-email', 'c@example.com'); await p.fill('#oc-msg', 'Hello there');
  await p.locator('.olympia-contact button').click(); await p.waitForLoadState('load');
  ok('contact form sent', (await p.locator('.alert--ok').count()) === 1, p.url());
  ok('contact email captured', (await mails(p)).length === 3);
  // admin
  const a = await ctx.newPage();
  await a.setViewportSize({ width: 1200, height: 900 });
  await go(a, '/wp-login.php'); await a.fill('#user_login', 'admin'); await a.fill('#user_pass', 'password'); await a.click('#wp-submit'); await a.waitForLoadState('load');
  await go(a, '/wp-admin/admin.php?page=olympia-bookings');
  ok('admin bookings list loads', (await a.locator('body').innerText()).includes('Browser Tester'), a.url());
  await a.locator('a', { hasText: /OLY-\d+|Browser Tester/ }).first().click(); await a.waitForLoadState('load');
  await a.selectOption('select[name=status]', 'confirmed');
  await a.locator('input[value="Save booking"]').click(); await a.waitForLoadState('load');
  ok('admin confirm saved', (await a.locator('body').innerText()).includes('Booking saved'));
  ok('confirm emails customer without ticking notify', (await mails(a)).some(m => m.includes('Booking confirmed')), JSON.stringify(await mails(a)));
  await a.selectOption('select[name=status]', 'cancelled');
  await a.locator('input[value="Save booking"]').click(); await a.waitForLoadState('load');
  ok('status dropdown cancel emails customer', (await mails(a)).some(m => /cancel/i.test(m)), JSON.stringify(await mails(a)));
  // block dates
  await go(a, '/wp-admin/admin.php?page=olympia-blocked');
  const bd = await a.locator('input[name=from]').count();
  if (bd) {
    const d = new Date(Date.now() + 20 * 864e5).toISOString().slice(0, 10);
    await a.fill('input[name=from]', d); await a.fill('input[name=note]', 'test');
    await a.locator('form:has(input[name=from]) [type=submit]').first().click(); await a.waitForLoadState('load');
    ok('block date added', (await a.locator('body').innerText()).includes(d));
    const av = await (await a.request.get(BASE + '/?rest_route=/olympia/v1/availability')).json();
    ok('blocked date unavailable via API', av.unavailable.includes(d));
  } else ok('blocked dates screen found', false, a.url());
  ok('no JS page errors', errs.length === 0, errs.join(';'));
  await br.close();
  process.exit(res.some(r => r[0] === 'FAIL') ? 1 : 0);
})().catch(async e => { console.log('CRASH', e.message.split('\n').slice(0,12).join(' ')); try { console.log(global.__p.url(), (await global.__p.content()).slice(0,300)); } catch (x) {} process.exit(2); });
