import { readFileSync } from 'node:fs';
import { encryptFieldToJson } from '../../../packages/javascript/dist/index.js';
import { parsePublicKeyMetadata } from '../../../packages/javascript/dist/metadata.js';

const [metadataPath, field, purpose, value] = process.argv.slice(2);
if (!metadataPath || !field || !purpose || value === undefined) {
  console.error('usage: encrypt.mjs <metadata.json> <field> <purpose> <value>');
  process.exit(1);
}

const metadata = parsePublicKeyMetadata(readFileSync(metadataPath, 'utf8'));
const payload = await encryptFieldToJson(value, { field, purpose, metadata });
process.stdout.write(payload);
