# secure-fields/php

Status: planned, not implemented, and not released.

This directory is reserved for the PHP core package. It currently contains no library code, Composer manifest, or cryptographic implementation.

## Intended role

The PHP core will:

- generate key pairs
- export public keys
- decrypt Secure Fields payloads
- validate protocol version, algorithm, key identifier, and inner envelope
- work independently of Laravel

Proposed package identifier: `secure-fields/php`

Proposed namespace: `SecureFields\`

These names are proposals. They are not claims that the package or namespace is registered.

## Conceptual API

The following API is a design target only. It does not work yet.

```php
$secureFields->decrypt($payload);
```

## Requirements when implementation begins

- PHP 8.3 or later
- Sodium extension
- PSR-4 autoloading
- PSR-12 coding style
- PHPUnit and PHPStan
- No custom cryptography
- No private keys committed to Git

See [`specification/`](../../specification/) for the proposed protocol.
