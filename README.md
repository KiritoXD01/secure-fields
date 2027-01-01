# Secure Fields

Protect sensitive data before it leaves the browser.

Secure Fields is an open-source, language-agnostic field-level encryption solution for web applications. It enables developers to encrypt sensitive form fields on the client side and securely decrypt them on the backend using public-key cryptography.

**Status:** experimental and not security-audited. Packages are not released. Do not use this project to protect production data.

## Overview

Secure Fields is designed so that selected form values can be encrypted in the browser with a backend public key. The matching private key stays on trusted backend infrastructure. The backend decrypts received values and then applies normal application validation.

The protocol is intended to be independent of programming languages and frameworks. Experimental PHP, JavaScript, and Laravel implementations exist in this repository and are unreleased.

## Problem statement

Web applications often send sensitive form values to a backend as ordinary request fields. TLS protects data in transit between the browser and the TLS terminator, but plaintext values can still appear in:

- application logs and error reports
- reverse-proxy or load-balancer logs
- intermediary systems that terminate TLS
- accidental debug output

Field-level encryption can reduce exposure of selected values after they leave the browser and before trusted backend code decrypts them. It is a defense-in-depth measure. It does not replace HTTPS, authentication, authorization, input validation, or secure key management.

## How it works

1. The backend generates a key pair and keeps the private key secret.
2. The frontend obtains the corresponding public key.
3. The frontend encrypts selected field values in the browser.
4. The browser submits ciphertext, not the original plaintext, for those fields. The experimental JavaScript SDK can keep that ciphertext in the named form field after the user finishes entering a value.
5. The backend decrypts the payload with the private key.
6. The application validates and processes the recovered values as untrusted input.

```mermaid
flowchart LR
  Browser["Browser form"] --> JS["JavaScript SDK experimental"]
  JS -->|"fetch public key"| Backend["Backend"]
  JS -->|"encrypt inner envelope"| Payload["JSON payload"]
  Payload -->|"HTTPS POST"| Backend
  Backend --> Decrypt["PHP core experimental"]
  Decrypt --> App["Application logic"]
```

HTTPS remains mandatory. Client-side encryption is not a substitute for transport security.

## Main features

These features describe the experimental design. PHP, JavaScript, and Laravel packages exist in this repository and are unreleased.

- Language-agnostic protocol with versioning and key identification
- Client-side encryption of selected form fields
- Backend decryption with a private key that never ships to the browser
- PHP core that can run independently of Laravel
- JavaScript SDK that can run independently of frontend frameworks
- Laravel integration package that uses the PHP core
- Interoperability tests across implementations
- No required external SaaS service

## Security principles

1. Security takes precedence over developer convenience.
2. Cryptographic algorithms are not implemented by this project. Established libraries are required.
3. The protocol must remain independent of languages and frameworks.
4. The frontend must never contain the backend private key.
5. The private key must remain exclusively in trusted backend infrastructure.
6. Security claims must stay precise.

This project does **not** protect against:

- malicious JavaScript or XSS
- compromised browser extensions
- a compromised backend
- theft of the backend private key
- a user inspecting or modifying code in their own browser

See [specification/SECURITY-CONSIDERATIONS.md](specification/SECURITY-CONSIDERATIONS.md) for the threat model.

Payment card data needs extra care. If the application backend holds the private key, it can decrypt a primary account number (PAN). That does not remove PCI DSS scope. Card verification values (CVV/CVC/CID) are sensitive authentication data and must not be stored after authorization, even in encrypted form.

## Current project status

The repository currently contains protocol drafts, architecture decision records, and experimental PHP, JavaScript, and Laravel packages.

- Experimental protocol version `"1"` uses `crypto_box_seal`. Envelope and validation rules are recorded experimental decisions. Those records are not independently reviewed and are not a frozen production protocol.
- Version `"1"` does not claim replay safety, origin binding, or production readiness. `multipart/form-data` is deferred.
- Experimental PHP, JavaScript, and Laravel implementations exist in this repository.
- No package has been published.
- No independent security review has been completed.
- PHP 8.3 remains the backend baseline.

A static bilingual site lives in [`website/`](website/) and is published at `https://kiritoxd01.github.io/secure-fields/`. The site summarizes this repository; packages remain unreleased.

A local client-server example lives in [`examples/client-server/`](examples/client-server/). It encrypts a selected field in the browser and decrypts it with the experimental PHP core. GitHub Pages cannot run that server or decrypt payloads. Follow the example README to run it on your machine.

Read the specification before proposing implementation work:

- [specification/PROTOCOL.md](specification/PROTOCOL.md)
- [specification/CRYPTOGRAPHY.md](specification/CRYPTOGRAPHY.md)
- [specification/PAYLOAD.md](specification/PAYLOAD.md)
- [specification/SECURITY-CONSIDERATIONS.md](specification/SECURITY-CONSIDERATIONS.md)
- [specification/OPEN-QUESTIONS.md](specification/OPEN-QUESTIONS.md)
- [specification/adr/](specification/adr/)

## Implementations

| Component | Identifier | Location | Status |
| --- | --- | --- | --- |
| PHP core | `secure-fields/php` | [packages/php](packages/php) | Experimental, not released |
| JavaScript SDK | `@secure-fields/javascript` | [packages/javascript](packages/javascript) | Experimental, not released |
| Laravel integration | `secure-fields/laravel` | [packages/laravel](packages/laravel) | Experimental, not released |

The PHP namespace is `SecureFields\`. These package identifiers are repository names. They are not claims that the names are registered or published.

## Installation status

Packages are not released. There is no published Composer or npm package. Local development uses the package directories in this repository.

Experimental JavaScript API:

```javascript
import { fetchPublicKeyMetadata, attachFormEncryption } from '@secure-fields/javascript';

const metadata = await fetchPublicKeyMetadata('/secure-fields/public-key');
attachFormEncryption(document.querySelector('#checkout-form'), {
    purpose: 'checkout.account',
    metadata,
});
```

Experimental HTML:

```html
<input
    type="text"
    name="account_number"
    data-secure-field
>
```

With `attachFormEncryption`, the experimental SDK inserts a visible entry control and keeps the named field as the submitted control. After blur, and before submit, reading that named field yields ciphertext rather than the original plaintext. The visible entry control still holds the typed value so it can be corrected. This is defense in depth only. It does not protect against XSS or malicious JavaScript.

Experimental PHP API:

```php
$decrypted = $decryptor->decrypt($payload, 'account_number', 'checkout.account');
```

Experimental Laravel API:

```php
use SecureFields\Laravel\Facades\SecureFields;

SecureFields::decryptAndReplace($request, [
    'account_number' => 'checkout.account',
]);
```

These APIs are experimental. They do not provide replay safety, origin binding, PCI DSS compliance, or production readiness.

## Contribution

Contributions are welcome, especially review of the protocol and threat model. Read [CONTRIBUTING.md](CONTRIBUTING.md) before opening a pull request.

Report suspected vulnerabilities privately as described in [SECURITY.md](SECURITY.md). Do not open a public issue for a security report.

## License

Secure Fields is released under the [MIT License](LICENSE).

## GitHub topics

Suggested repository topics:

`encryption` `cryptography` `field-encryption` `php` `javascript` `libsodium` `security` `laravel` `open-source`
