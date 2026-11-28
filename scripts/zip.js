#!/usr/bin/env node
// Minimal zip writer (deflate) used by build-zips.sh when the zip command is missing.
// Usage: node zip.js <parent dir> <folder> <output zip>
const fs = require('fs');
const path = require('path');
const zlib = require('zlib');
const [parent, folder, out] = process.argv.slice(2);
if (!parent || !folder || !out) { console.error('usage: zip.js <parent> <folder> <out>'); process.exit(1); }

const table = Array.from({ length: 256 }, (_, n) => { let c = n; for (let k = 0; k < 8; k++) c = c & 1 ? 0xedb88320 ^ (c >>> 1) : c >>> 1; return c >>> 0; });
const crc32 = (b) => { let c = 0xffffffff; for (const x of b) c = table[(c ^ x) & 0xff] ^ (c >>> 8); return (c ^ 0xffffffff) >>> 0; };

function walk(rel) {
  return fs.readdirSync(path.join(parent, rel), { withFileTypes: true }).flatMap((e) => {
    const r = rel + '/' + e.name;
    if (e.name === '.DS_Store' || r.includes('/tests')) return [];
    return e.isDirectory() ? walk(r) : [r];
  });
}

const parts = [], central = [];
let offset = 0;
for (const rel of walk(folder).sort()) {
  const data = fs.readFileSync(path.join(parent, rel));
  const comp = zlib.deflateRawSync(data);
  const name = Buffer.from(rel);
  const crc = crc32(data);
  const h = Buffer.alloc(30);
  h.writeUInt32LE(0x04034b50, 0); h.writeUInt16LE(20, 4); h.writeUInt16LE(0x0800, 6); h.writeUInt16LE(8, 8);
  h.writeUInt16LE(0, 10); h.writeUInt16LE(0x21, 12); // fixed DOS time/date
  h.writeUInt32LE(crc, 14); h.writeUInt32LE(comp.length, 18); h.writeUInt32LE(data.length, 22); h.writeUInt16LE(name.length, 26);
  parts.push(h, name, comp);
  const c = Buffer.alloc(46);
  c.writeUInt32LE(0x02014b50, 0); c.writeUInt16LE(20, 4); c.writeUInt16LE(20, 6); c.writeUInt16LE(0x0800, 8); c.writeUInt16LE(8, 10);
  c.writeUInt16LE(0x21, 14); c.writeUInt32LE(crc, 16); c.writeUInt32LE(comp.length, 20); c.writeUInt32LE(data.length, 24);
  c.writeUInt16LE(name.length, 28); c.writeUInt32LE(offset, 42);
  central.push(c, name);
  offset += 30 + name.length + comp.length;
}
const cd = Buffer.concat(central);
const end = Buffer.alloc(22);
end.writeUInt32LE(0x06054b50, 0); end.writeUInt16LE(central.length / 2, 8); end.writeUInt16LE(central.length / 2, 10);
end.writeUInt32LE(cd.length, 12); end.writeUInt32LE(offset, 16);
fs.writeFileSync(out, Buffer.concat([...parts, cd, end]));
