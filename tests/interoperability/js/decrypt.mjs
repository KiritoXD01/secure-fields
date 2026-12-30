import { readFileSync } from 'node:fs';
import { decodeBase64 } from '../../../packages/javascript/dist/base64.js';
import { decryptPayload } from '../../../packages/javascript/dist/server.js';

const [publicPath, secretPath, keyId, field, purpose] = process.argv.slice(2);
if (!publicPath || !secretPath || !keyId || !field || !purpose) {
  console.error('usage: decrypt.mjs <public.b64> <secret.b64> <key-id> <field> <purpose>');
  process.exit(1);
}

const payload = readFileSync(0, 'utf8');
try {
  const decrypted = await decryptPayload(payload, {
    expectedField: field,
    expectedPurpose: purpose,
    keys: [
      {
        keyId,
        publicKey: decodeBase64(readFileSync(publicPath, 'utf8').trim()),
        secretKey: decodeBase64(readFileSync(secretPath, 'utf8').trim()),
      },
    ],
  });
  process.stdout.write(decrypted.value);
} catch {
  console.error('invalid_payload');
  process.exit(2);
}
