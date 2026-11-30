/* Olympia booking form: vanilla JS, mobile first. Config comes from window.OlympiaBooking. */
(function () {
	'use strict';
	var C = window.OlympiaBooking;
	var root = document.getElementById('olympia-booking-app');
	if (!C || !root) { return; }
	// wp_localize_script turns top level scalars into strings, so coerce numbers before doing arithmetic.
	C.minHours = parseFloat(C.minHours) || 2;
	C.maxHours = parseFloat(C.maxHours) || 8;

	function hasService(k) { return !!k && C.services.some(function (s) { return s.key === k; }); }
	var STEPS = ['Service', 'Hours', 'Frequency', 'Area', 'Date and time', 'Extras', 'Your details', 'Review'];
	var state = {
		step: 0, service: hasService(C.preselect) ? C.preselect : (C.services[0] ? C.services[0].key : ''), hours: C.minHours,
		frequency: '', area: '', areaOk: false, postcode: '', suburb: '', areaMsg: '',
		date: '', slot: '', slots: null, extras: [],
		name: '', phone: '', email: '', address: '', pets: '', access: '', parking: '', notes: '',
		website: '', nonce: '', unavailable: null, today: '', days: 60, busy: false, error: '', done: null
	};

	function h(tag, attrs, kids) {
		var el = document.createElement(tag);
		Object.keys(attrs || {}).forEach(function (k) {
			if (k === 'class') { el.className = attrs[k]; }
			else if (k.indexOf('on') === 0) { el.addEventListener(k.slice(2), attrs[k]); }
			else if (attrs[k] !== false && attrs[k] !== null && attrs[k] !== undefined) { el.setAttribute(k, attrs[k]); }
		});
		[].concat(kids === undefined ? [] : kids).forEach(function (c) {
			if (c === null || c === undefined || c === false) { return; }
			el.appendChild(typeof c === 'string' || typeof c === 'number' ? document.createTextNode(String(c)) : c);
		});
		return el;
	}
	function money(n) { return '$' + Number(n).toFixed(2); }
	function find(list, key) { return list.filter(function (i) { return i.key === key; })[0]; }
	function api(path, opts) {
		return fetch(C.api + path, opts).then(function (r) {
			return r.json().then(function (j) { return { ok: r.ok, data: j }; });
		});
	}

	/* Pricing: the server recalculates and rejects any mismatch. */
	function quote() {
		var svc = find(C.services, state.service) || { rate: 0, tbc: false, label: '' };
		var base = Math.round(state.hours * svc.rate * 100) / 100;
		var extras = 0, tbc = svc.tbc ? [svc.label] : [];
		state.extras.forEach(function (k) {
			var x = find(C.extras, k);
			if (!x) { return; }
			if (x.price === null) { tbc.push(x.label); } else { extras += x.price; }
		});
		return { base: base, rate: svc.rate, svc: svc, total: Math.round((base + extras) * 100) / 100, tbc: tbc };
	}

	function priceBar() {
		var q = quote();
		return h('div', { class: 'ob-price', 'aria-live': 'polite' }, [
			h('span', {}, state.hours + ' hours x ' + money(q.rate) + '/hr'),
			h('strong', {}, money(q.total) + ' ' + C.currency),
			q.tbc.length ? h('small', {}, 'Estimate. Still to be confirmed: ' + q.tbc.join(', ')) : null
		]);
	}

	function radioCards(name, items, current, onPick) {
		return h('div', { class: 'ob-cards', role: 'radiogroup' }, items.map(function (it) {
			return h('button', {
				type: 'button', class: 'ob-card' + (it.key === current ? ' is-on' : ''), role: 'radio',
				'aria-checked': it.key === current ? 'true' : 'false', onclick: function () { onPick(it.key); }
			}, [h('span', {}, it.label), it.sub ? h('small', {}, it.sub) : null]);
		}));
	}

	function field(label, id, value, onInput, attrs) {
		var input = h(attrs && attrs.tag === 'textarea' ? 'textarea' : 'input', Object.assign({ id: id, class: 'ob-input', value: value }, attrs || {}));
		if (input.tagName === 'TEXTAREA') { input.value = value; }
		input.addEventListener('input', function () { onInput(input.value); });
		return h('div', { class: 'ob-field' }, [h('label', { for: id }, label), input]);
	}

	var steps = [
		function stepService() {
			return [h('h3', {}, 'Choose your clean'), radioCards('service', C.services.map(function (s) {
				return { key: s.key, label: s.label, sub: s.tbc ? 'Price to be confirmed' : money(s.rate) + ' per hour' };
			}), state.service, function (k) { state.service = k; render(); })];
		},
		function stepHours() {
			var opts = [];
			for (var x = C.minHours; x <= C.maxHours + 0.001; x += 0.5) { opts.push(x); }
			var sel = h('select', { id: 'ob-hours', class: 'ob-input', onchange: function (e) { state.hours = parseFloat(e.target.value); render(); } },
				opts.map(function (v) { return h('option', { value: v, selected: v === state.hours }, v + ' hours'); }));
			return [h('h3', {}, 'How many hours?'), h('p', {}, 'Minimum ' + C.minHours + ' hours. Half hour steps.'), h('div', { class: 'ob-field' }, [h('label', { for: 'ob-hours' }, 'Hours'), sel])];
		},
		function stepFrequency() {
			return [h('h3', {}, 'How often?'), radioCards('frequency', C.frequencies, state.frequency, function (k) { state.frequency = k; render(); })];
		},
		function stepArea() {
			var msg = h('p', { class: 'ob-msg' + (state.areaOk ? ' ok' : ' bad'), role: 'status' }, state.areaOk ? 'Great, we service ' + (state.suburb ? state.suburb + ' ' : '') + state.postcode + '.' : state.areaMsg);
			var input = field('Suburb or postcode', 'ob-area', state.area, function (v) {
				state.area = v; state.areaOk = false; state.areaMsg = '';
				clearTimeout(stepArea.t);
				stepArea.t = setTimeout(checkArea, 350);
			}, { autocomplete: 'postal-code', placeholder: 'e.g. 3000 or Richmond' });
			return [h('h3', {}, 'Where is the clean?'), input, msg];
		},
		function stepDate() {
			var out = [h('h3', {}, 'Pick a date and time')];
			if (!state.unavailable) { return out.concat(h('p', {}, 'Loading availability...')); }
			var grid = h('div', { class: 'ob-days' });
			for (var i = 0; i <= state.days; i++) {
				var d = addDays(state.today, i), off = state.unavailable.indexOf(d) !== -1;
				grid.appendChild(h('button', {
					type: 'button', disabled: off, class: 'ob-day' + (d === state.date ? ' is-on' : ''),
					'aria-label': d + (off ? ' unavailable' : ''), onclick: pickDate.bind(null, d)
				}, [h('small', {}, dayName(d)), h('strong', {}, String(parseInt(d.slice(8), 10))), h('small', {}, monthName(d))]));
			}
			out.push(grid);
			if (state.date) {
				out.push(h('h4', {}, 'Start time'));
				out.push(state.slots === null ? h('p', {}, 'Loading times...') : h('div', { class: 'ob-slots' }, state.slots.map(function (s) {
					return h('button', { type: 'button', disabled: !s.available, class: 'ob-slot' + (s.time === state.slot ? ' is-on' : ''), onclick: function () { state.slot = s.time; render(); } }, s.time + (s.available ? '' : ' (full)'));
				})));
			}
			return out;
		},
		function stepExtras() {
			return [h('h3', {}, 'Any extras? (optional)'), h('div', { class: 'ob-checks' }, C.extras.map(function (x) {
				var cb = h('input', { type: 'checkbox', id: 'ob-x-' + x.key, checked: state.extras.indexOf(x.key) !== -1 });
				cb.addEventListener('change', function () {
					state.extras = state.extras.filter(function (k) { return k !== x.key; });
					if (cb.checked) { state.extras.push(x.key); }
					render();
				});
				return h('label', { class: 'ob-check', for: 'ob-x-' + x.key }, [cb, ' ' + x.label + ' ', h('em', {}, x.price === null ? 'TBC' : '+' + money(x.price))]);
			}))];
		},
		function stepDetails() {
			var set = function (k) { return function (v) { state[k] = v; }; };
			return [h('h3', {}, 'Your details'),
				field('Full name', 'ob-name', state.name, set('name'), { autocomplete: 'name' }),
				field('Mobile phone', 'ob-phone', state.phone, set('phone'), { type: 'tel', autocomplete: 'tel' }),
				field('Email', 'ob-email', state.email, set('email'), { type: 'email', autocomplete: 'email' }),
				field('Street address', 'ob-address', state.address, set('address'), { autocomplete: 'street-address' }),
				field('Pets at home?', 'ob-pets', state.pets, set('pets'), { placeholder: 'e.g. one friendly dog' }),
				field('How do we get in?', 'ob-access', state.access, set('access'), { placeholder: 'Key safe, someone home...' }),
				field('Parking', 'ob-parking', state.parking, set('parking'), { placeholder: 'Street, driveway...' }),
				field('Anything else?', 'ob-notes', state.notes, set('notes'), { tag: 'textarea', rows: '3' }),
				h('div', { class: 'ob-hp', 'aria-hidden': 'true' }, [h('label', { for: 'ob-website' }, 'Website'), h('input', { id: 'ob-website', tabindex: '-1', autocomplete: 'off', oninput: function (e) { state.website = e.target.value; } })])];
		},
		function stepReview() {
			var q = quote(), svc = q.svc;
			var rows = [
				['Service', svc.label], ['Hours', state.hours + ' hours at ' + money(q.rate) + '/hr'],
				['Frequency', (find(C.frequencies, state.frequency) || {}).label], ['Area', (state.suburb ? state.suburb + ' ' : '') + state.postcode],
				['When', state.date + ' at ' + state.slot],
				['Extras', state.extras.map(function (k) { var x = find(C.extras, k); return x.label + (x.price === null ? ' (TBC)' : ' ' + money(x.price)); }).join(', ') || 'None'],
				['Name', state.name], ['Phone', state.phone], ['Email', state.email], ['Address', state.address],
				['Payment', C.stripe ? 'Pay online after you confirm' : 'Pay after the clean']
			];
			var dl = h('dl', { class: 'ob-summary' });
			rows.forEach(function (r) { dl.appendChild(h('dt', {}, r[0])); dl.appendChild(h('dd', {}, r[1] || '')); });
			return [h('h3', {}, 'Check and confirm'), dl, priceBar()];
		}
	];

	function addDays(s, n) { var d = new Date(s + 'T12:00:00Z'); d.setUTCDate(d.getUTCDate() + n); return d.toISOString().slice(0, 10); }
	function dayName(s) { return ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'][new Date(s + 'T12:00:00Z').getUTCDay()]; }
	function monthName(s) { return ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'][parseInt(s.slice(5, 7), 10) - 1]; }

	function checkArea() {
		var q = state.area.trim();
		if (!q) { return; }
		api('check-area?q=' + encodeURIComponent(q)).then(function (r) {
			if (q !== state.area.trim()) { return; }
			state.areaOk = !!r.data.ok; state.postcode = r.data.postcode || ''; state.suburb = r.data.suburb || ''; state.areaMsg = r.data.message || '';
			var msg = root.querySelector('.ob-msg');
			if (msg) {
				msg.className = 'ob-msg ' + (state.areaOk ? 'ok' : 'bad');
				msg.textContent = state.areaOk ? 'Great, we service ' + (state.suburb ? state.suburb + ' ' : '') + state.postcode + '.' : state.areaMsg;
			}
			updateNav();
		}).catch(function () { state.areaMsg = 'Could not check the area. Please try again.'; });
	}

	function pickDate(d) {
		state.date = d; state.slot = ''; state.slots = null; render();
		api('availability?date=' + d).then(function (r) {
			if (state.date !== d) { return; }
			state.slots = r.data.slots || []; render();
		});
	}

	function valid(i) {
		switch (i) {
			case 0: return !!state.service;
			case 1: return state.hours >= C.minHours && state.hours <= C.maxHours;
			case 2: return !!state.frequency;
			case 3: return state.areaOk;
			case 4: return !!state.date && !!state.slot;
			case 6: return state.name.trim() && state.phone.replace(/\D/g, '').length >= 8 && /^\S+@\S+\.\S+$/.test(state.email) && state.address.trim();
			default: return true;
		}
	}

	function submit() {
		state.busy = true; state.error = ''; render();
		var q = quote();
		var body = {
			nonce: state.nonce, service: state.service, hours: state.hours, price: q.total, frequency: state.frequency,
			postcode: state.postcode, suburb: state.suburb, date: state.date, slot: state.slot, extras: state.extras,
			name: state.name, phone: state.phone, email: state.email, address: state.address, pets: state.pets,
			access: state.access, parking: state.parking, notes: state.notes, website: state.website
		};
		api('create-booking', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) }).then(function (r) {
			state.busy = false;
			if (r.ok && r.data.success) {
				state.done = r.data;
				if (r.data.checkout_url) { window.location.href = r.data.checkout_url; return; }
			} else {
				state.error = (r.data && r.data.message) || 'Something went wrong. Please call us on ' + C.phone + '.';
			}
			render();
		}).catch(function () {
			state.busy = false; state.error = 'Network problem. Please try again or call ' + C.phone + '.'; render();
		});
	}

	var nav;
	function updateNav() {
		if (!nav) { return; }
		var next = nav.querySelector('.ob-next');
		if (next && state.step < STEPS.length - 1) { next.disabled = !valid(state.step); }
	}

	function render() {
		var focusId = document.activeElement && root.contains(document.activeElement) ? document.activeElement.id : '';
		root.textContent = '';
		if (state.done) {
			root.appendChild(h('div', { class: 'ob-done', role: 'status' }, [
				h('h3', {}, 'Booking received'), h('p', {}, 'Your reference is ' + state.done.reference + '. A confirmation email is on its way.'),
				h('p', {}, 'Total: ' + money(state.done.total) + ' ' + C.currency + (state.done.tbc && state.done.tbc.length ? ' (items to be confirmed: ' + state.done.tbc.join(', ') + ')' : '')),
				state.done.payment_note ? h('p', {}, 'Online payment is unavailable right now, so you can pay after the clean.') : null
			]));
			return;
		}
		if (C.paidRef) {
			root.appendChild(h('div', { class: 'ob-done', role: 'status' }, [h('h3', {}, 'Thank you'), h('p', {}, 'Payment received for ' + C.paidRef + '. We will confirm your booking shortly.')]));
			return;
		}
		var bar = h('ol', { class: 'ob-steps' }, STEPS.map(function (s, i) {
			return h('li', { class: i === state.step ? 'is-on' : (i < state.step ? 'is-done' : ''), 'aria-current': i === state.step ? 'step' : false }, s);
		}));
		var body = h('div', { class: 'ob-body' }, steps[state.step]());
		var last = state.step === STEPS.length - 1;
		nav = h('div', { class: 'ob-nav' }, [
			state.step > 0 ? h('button', { type: 'button', class: 'ob-btn ob-back', onclick: function () { state.step--; render(); } }, 'Back') : h('span'),
			last ? h('button', { type: 'button', class: 'ob-btn ob-primary', disabled: state.busy, onclick: submit }, state.busy ? 'Sending...' : 'Confirm booking')
				: h('button', { type: 'button', class: 'ob-btn ob-primary ob-next', disabled: !valid(state.step), onclick: function () { state.step++; render(); window.scrollTo && root.scrollIntoView({ behavior: 'smooth', block: 'start' }); } }, 'Next')
		]);
		root.appendChild(bar);
		root.appendChild(body);
		if (state.step < 7 && state.step !== 3) { root.appendChild(priceBar()); }
		if (state.error) { root.appendChild(h('p', { class: 'ob-msg bad', role: 'alert' }, state.error)); }
		root.appendChild(nav);
		if (focusId) { var f = document.getElementById(focusId); if (f) { f.focus(); if (f.setSelectionRange && f.type === 'text') { var l = f.value.length; f.setSelectionRange(l, l); } } }
	}

	// Typing in text inputs must not re-render the form; only update Next state.
	root.addEventListener('input', function (e) { if (e.target.tagName === 'INPUT' || e.target.tagName === 'TEXTAREA') { updateNav(); } });

	function boot() {
		render();
		api('nonce').then(function (r) { state.nonce = r.data.nonce; });
		api('availability').then(function (r) {
			state.unavailable = r.data.unavailable || []; state.today = r.data.today; state.days = r.data.days;
			if (state.step === 4) { render(); }
		});
	}
	boot();
})();
