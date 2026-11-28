#!/usr/bin/env node
// Builds content/olympia-import.xml (WXR 1.2) from the theme page files.
const fs = require('fs');
const path = require('path');
const root = path.join(__dirname, '..');
const dir = path.join(root, 'wp-content/themes/olympia-cleaning/content/pages');
const pages = [['home', 'Home'], ['services', 'Services'], ['book', 'Book Online'], ['about', 'About Us'], ['contact', 'Contact'], ['privacy-policy', 'Privacy Policy'], ['terms', 'Terms']];
const cdata = (s) => '<![CDATA[' + String(s).replace(/\]\]>/g, ']]]]><![CDATA[>') + ']]>';
let items = '';
pages.forEach(([slug, title], i) => {
  const body = fs.readFileSync(path.join(dir, slug + '.html'), 'utf8');
  items += `
	<item>
		<title>${cdata(title)}</title>
		<link>https://example.com.au/${slug}/</link>
		<dc:creator>${cdata('admin')}</dc:creator>
		<guid isPermaLink="false">https://example.com.au/?page_id=${100 + i}</guid>
		<content:encoded>${cdata(body)}</content:encoded>
		<excerpt:encoded>${cdata('')}</excerpt:encoded>
		<wp:post_id>${100 + i}</wp:post_id>
		<wp:post_date>${cdata('2025-01-01 00:00:00')}</wp:post_date>
		<wp:post_date_gmt>${cdata('2025-01-01 00:00:00')}</wp:post_date_gmt>
		<wp:post_name>${cdata(slug)}</wp:post_name>
		<wp:status>${cdata('publish')}</wp:status>
		<wp:post_parent>0</wp:post_parent>
		<wp:menu_order>${i}</wp:menu_order>
		<wp:post_type>${cdata('page')}</wp:post_type>
	</item>`;
});
const xml = `<?xml version="1.0" encoding="UTF-8" ?>
<rss version="2.0" xmlns:excerpt="http://wordpress.org/export/1.2/excerpt/" xmlns:content="http://purl.org/rss/1.0/modules/content/" xmlns:wfw="http://wellformedweb.org/CommentAPI/" xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:wp="http://wordpress.org/export/1.2/">
<channel>
	<title>Olympia Cleaning House</title>
	<link>https://example.com.au</link>
	<description>House cleaning in Melbourne</description>
	<language>en-AU</language>
	<wp:wxr_version>1.2</wp:wxr_version>
	<wp:base_site_url>https://example.com.au</wp:base_site_url>
	<wp:base_blog_url>https://example.com.au</wp:base_blog_url>${items}
</channel>
</rss>
`;
fs.writeFileSync(path.join(root, 'content/olympia-import.xml'), xml);
console.log('Wrote content/olympia-import.xml');
