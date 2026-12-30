# Interoperability tests

Status: experimental suite present. These tests are not an independent security review and do not make Secure Fields production-ready.

This directory proves that the experimental PHP and JavaScript implementations can encrypt in one language and decrypt in the other.

## What the suite covers

- PHP decryption of JavaScript `crypto_box_seal` payloads
- JavaScript decryption of PHP `crypto_box_seal` payloads
- matching standard Base64 public keys and ciphertext
- rejection of field or purpose mismatches
- generic failure without plaintext fallback

The suite generates a temporary test key pair at runtime and uses fake field values only. Private keys are written only to a temporary directory and deleted afterwards.

Replay rejection is not claimed. Temporary expiry checks exist in the packages, but a captured payload can still be replayed until expiry plus skew.

## Run

Install both packages, build the JavaScript SDK, then run:

```bash
composer install --working-dir=packages/php
npm ci --prefix packages/javascript
npm run build --prefix packages/javascript
tests/interoperability/run.sh
```
