# Local client-server example

Status: **experimental local demo**. The PHP and JavaScript packages are unpublished, not independently reviewed, and not production-ready.

This directory is a runnable client-server page for the repository packages:

- Browser: [`@secure-fields/javascript`](../../packages/javascript)
- Server: [`secure-fields/php`](../../packages/php) (`SecureFields\`)

No frontend or backend framework is used. PHP 8.3 is required.

GitHub Pages is a static site. It cannot run this server or decrypt payloads. Run the example locally.

## What the page shows

1. The server publishes only temporary public-key metadata.
2. The form has one unprotected field (`note`) and one protected field (`account_number`).
3. The browser encrypts the protected field with the public key.
4. The page displays the JSON body the browser sends. The protected field is ciphertext, not the typed value.
5. The PHP server decrypts the protected field with a private key that stays on disk and shows the recovered values.

Use fake fixtures only, such as `demo-note` and `fake-account-0001`.

This demo does **not** provide:

- production readiness
- an independent security audit
- replay safety
- origin binding
- PCI DSS compliance
- protection against XSS or malicious JavaScript

HTTPS remains mandatory outside this local HTTP demo. Temporary expiry is freshness metadata, not replay detection.

## Run locally

From the repository root:

```bash
composer install --working-dir=packages/php
npm ci --prefix packages/javascript
npm run build --prefix packages/javascript
examples/client-server/bin/start.sh
```

Open `http://127.0.0.1:8080/`.

`start.sh` generates a local key file on first run if it is missing:

`examples/client-server/private/keypair.json`

That directory is gitignored. Do not commit the file, copy it into `public/`, or paste it into issues. To replace the local demo key:

```bash
php examples/client-server/bin/generate-keys.php --force
```

The browser receives only `GET /secure-fields/public-key`. The submit endpoint is `POST /submit`. Invalid payloads fail closed with HTTP 400 and `{"error":"invalid_payload"}`.

## Tests

```bash
packages/php/vendor/bin/phpunit -c examples/client-server/phpunit.xml.dist
```

The tests cover public-key metadata, decryption of a protected field, rejection of a plaintext protected field, and refusal to serve unmapped or traversed paths.

## Related placeholders

[`../vanilla-js`](../vanilla-js) and [`../vanilla-php`](../vanilla-php) still describe the planned single-language samples. This directory is the working combined flow.
