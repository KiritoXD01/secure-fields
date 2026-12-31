# @secure-fields/javascript

Status: **experimental implementation in this repository**. The package is not released, not independently reviewed, and not production-ready.

This directory contains the framework-agnostic JavaScript/TypeScript SDK. Browser code encrypts selected fields. Node/backend code can decrypt. The default entry point does not include decryption.

## Role

The JavaScript SDK:

- retrieves and parses temporary public-key metadata
- builds the inner envelope and encrypts selected fields with libsodium.js
- can attach to ordinary HTML forms without a frontend framework
- fails closed when encryption fails
- refuses to encrypt a value that already looks like a Secure Fields payload
- decrypts payloads in Node when the backend private key is available

Package identifier: `@secure-fields/javascript`

This name is a repository identifier. It is not a claim that the package is published.

## Browser encryption

The application must supply `purpose`. The SDK does not invent a default purpose.

```javascript
import {
  fetchPublicKeyMetadata,
  encryptFieldToJson,
  attachFormEncryption,
} from '@secure-fields/javascript';

const metadata = await fetchPublicKeyMetadata('/secure-fields/public-key');

const payload = await encryptFieldToJson('fake-account-0001', {
  field: 'account_number',
  purpose: 'checkout.account',
  metadata,
});

const form = document.querySelector('#checkout-form');
attachFormEncryption(form, {
  purpose: 'checkout.account',
  metadata,
  representation: 'form-urlencoded',
});
```

```html
<form id="checkout-form" method="post">
  <input type="text" name="username" />
  <input type="text" name="account_number" data-secure-field />
</form>
```

`attachFormEncryption` wraps each marked control. The original named field stays in the form and is the submitted control. A visible entry control is inserted for typing and correction. The entry control has no `name`, so it is not submitted. If the original control had an `id`, that `id` stays on the named field and labels are pointed at the entry control.

After attach, the named field does not keep the original plaintext. On blur, and again before submit or `sealProtectedFields()`, the SDK writes the Secure Fields ciphertext into the named field. Reading that named field's `value`, or serializing the form with `FormData`, then yields ciphertext for a successfully sealed field. The visible entry control still holds the typed plaintext so the user can edit it. Empty named-field values can appear while the user is still typing or after a failed seal.

For `application/x-www-form-urlencoded`, the named field is submitted as the serialized outer JSON payload. For `application/json`, pass `representation: 'json'` and handle the encrypted object in `onEncryptedJson`. If encryption fails, the form is not submitted, the named field is cleared, and plaintext is not sent as a fallback.

`encryptFormFields()` still encrypts the current entry or unmarked field value and returns the payloads. Applications that serialize a form themselves should call `sealProtectedFields()` first.

This browser behavior is defense in depth only. It does not protect against XSS, malicious JavaScript, compromised extensions, a user inspecting their own browser, or a compromised backend. The visible entry control, and any in-memory copy of the typed value, remain plaintext. HTTPS remains mandatory. The backend private key must never ship to the browser.

## Node decryption

Decryption lives on the `@secure-fields/javascript/server` entry point. Do not ship private keys or this entry point to the browser.

```javascript
import { decryptPayload } from '@secure-fields/javascript/server';

const decrypted = await decryptPayload(payloadJson, {
  expectedField: 'account_number',
  expectedPurpose: 'checkout.account',
  keys: [{ keyId: 'key_01', publicKey, secretKey }],
});
```

`publicKey` and `secretKey` are raw `Uint8Array` values. Load them from backend secret storage. Do not put them in frontend bundles, logs, or examples.

## Public-key metadata

CQ-20 remains open. The SDK currently accepts this temporary document:

```json
{
  "version": "1",
  "algorithm": "crypto_box_seal",
  "key_id": "key_01",
  "public_key": "BASE64_ENCODED_PUBLIC_KEY"
}
```

Fetching the document over HTTPS trusts the page origin. The SDK does not pin keys or verify out-of-band fingerprints.

## Security limits

Encryption uses libsodium.js `crypto_box_seal`. The SDK does not implement custom cryptography. Version `"1"` uses standard Base64 with padding, not the libsodium.js default Base64 variant.

This implementation does **not** provide:

- replay safety
- origin binding
- sender authentication
- PCI DSS compliance
- production readiness
- protection against XSS or a user inspecting the visible entry control

Temporary expiry (`exp = iat + 300`) is freshness metadata. It is not replay detection.

## Development

```bash
npm install
npm test
npm run lint
npm run format
npm run build
```

See [`specification/`](../../specification/) for the experimental protocol.
