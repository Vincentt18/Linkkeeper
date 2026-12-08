const fs = require('node:fs');
const path = require('node:path');

const fontSource = path.join(
  __dirname,
  '..',
  'node_modules',
  '@fontsource-variable',
  'inter',
  'files',
  'inter-latin-wght-normal.woff2',
);
const fontTargetDirectory = path.join(__dirname, '..', 'public', 'assets', 'fonts');

fs.mkdirSync(fontTargetDirectory, { recursive: true });
fs.copyFileSync(fontSource, path.join(fontTargetDirectory, 'inter-latin-wght-normal.woff2'));
