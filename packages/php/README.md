# secure-fields/php

Status: **experimental implementation in this repository**. The package is not released, not independently reviewed, and not production-ready.

This directory contains the framework-agnostic PHP core. It does not depend on Laravel or any other framework.

## Role

The PHP core:

- generates key pairs with libsodium
- exports public-key metadata
- encrypts field values for tests and interoperability
- decrypts Secure Fields payloads
- validates protocol version, algorithm, key identifier, and the inner envelope
- fails closed on unknown versions, algorithms, keys, and malformed payloads

Package identifier: `secure-fields/php`

Namespace: `SecureFields\`

These names are repository identifiers. They are not a claim that the package is published.

## Requirements

- PHP 8.3 or later
- Sodium extension
- Composer for development dependencies

## Experimental API

Generate a key pair on trusted backend infrastructure. Keep the combined keypair out of Git, logs, browsers, and examples.

```php
use SecureFields\Decryptor;
use SecureFields\Encryptor;
use SecureFields\Key\KeyPair;
use SecureFields\Key\KeyRing;

$keyPair = KeyPair::generate('key_01');
$metadata = $keyPair->publicMetadata();

$payload = (new Encryptor())->encrypt(
    'fake-account-0001',
    'account_number',
    'checkout.account',
    $keyPair->publicKey(),
);

$ring = new KeyRing();
$ring->add($keyPair);

$decrypted = (new Decryptor($ring))->decrypt(
    $payload,
    'account_number',
    'checkout.account',
);
```

The example values above are fake fixtures. `checkout.account` is an application-defined purpose, not a protocol default.

`Decryptor::decrypt()` returns the recovered `value` for ordinary application validation. A successful decryption does not authenticate the sender, prove origin, or detect replay.

On failure, the core throws `SecureFields\Exception\InvalidPayloadException`. The exception message is the generic string `invalid_payload`. Temporary experimental client behavior is HTTP 400 with body `{"error":"invalid_payload"}`. Distinct failure causes must not be returned to clients.

`SecureFields\Http\RequestDecryptor` can read experimental `application/json` and `application/x-www-form-urlencoded` bodies. `multipart/form-data` is deferred and is not implemented.

An optional `NonceStore` can reject reused nonces when an application chooses to require uniqueness. That hook is not a default replay policy.

## Public-key metadata

CQ-20 remains open. This package currently exports a temporary document:

```json
{
  "version": "1",
  "algorithm": "crypto_box_seal",
  "key_id": "key_01",
  "public_key": "BASE64_ENCODED_PUBLIC_KEY"
}
```

The public key is the raw 32-byte `crypto_box` key, encoded with standard Base64 and padding. This shape is experimental.

## Security limits

This implementation uses `crypto_box_seal` only. It does not implement custom cryptography.

It does **not** provide:

- replay safety
- origin binding
- sender authentication
- PCI DSS compliance
- production readiness

Temporary expiry checks (`exp = iat + 300`, 60 seconds of clock skew) are freshness controls. A captured payload can still be replayed until expiry plus skew unless the application adds its own uniqueness policy.

Do not log decrypted values, inner envelopes, or private keys.

## Development

```bash
composer install
composer test
composer stan
composer cs
```

See [`specification/`](../../specification/) for the experimental protocol.
