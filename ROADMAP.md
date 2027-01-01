# Roadmap

Secure Fields is experimental and not security-audited. Dates are not committed. CQ-01 through CQ-03 and the experimental envelope decisions are recorded for protocol version `"1"`. Remaining protocol decisions stay `PROPOSED` or `OPEN` until they complete review. Recording those decisions is not an independent security review and does not make the project production-ready.

## 0.1.0 — Protocol Foundation

- Cryptographic design
- Protocol specification
- Payload format
- Threat model

Status: in progress. Draft documents exist in [`specification/`](specification/). Experimental version `"1"` uses `crypto_box_seal`. PHP 8.3 remains the backend baseline. Envelope field set, nonce length, `purpose`, parse and reject rules, size limits, `key_id` format, and JSON versus form-urlencoded representation are recorded as experimental decisions. Canonical inner-JSON bytes, replay policy, `multipart/form-data`, and other remaining decisions stay `OPEN` or deferred. Temporary expiry and generic-error defaults are documented for validators. The working list is [`specification/OPEN-QUESTIONS.md`](specification/OPEN-QUESTIONS.md).

## 0.2.0 — PHP Core

- Key generation
- Public key export
- Encryption and decryption primitives where appropriate
- Payload validation
- Tests

Status: experimental implementation exists in [`packages/php`](packages/php). The package is unreleased.

The PHP core works independently of Laravel. Package identifier: `secure-fields/php`. Namespace: `SecureFields\`.

## 0.3.0 — JavaScript SDK

- Public key retrieval
- Field encryption
- Form integration
- Tests

Status: experimental implementation exists in [`packages/javascript`](packages/javascript). The package is unreleased. Browser code encrypts. Node/backend code can decrypt. The public-key metadata document is temporary because CQ-20 remains open.

The JavaScript SDK works independently of frontend frameworks. Package identifier: `@secure-fields/javascript`.

## 0.4.0 — Laravel Integration

- Service provider
- Configuration
- Facade
- Request integration

Status: experimental implementation exists in [`packages/laravel`](packages/laravel). The package is unreleased.

Package identifier: `secure-fields/laravel`. This package depends on the PHP core rather than reimplementing cryptography. `multipart/form-data` remains deferred.

## 1.0.0 — Stable Release

- Interoperability tests
- Documentation
- Independent security review
- Stable protocol

Status: experimental interoperability tests exist in [`tests/interoperability/`](tests/interoperability/). A stable release still requires a frozen protocol version, published interoperability results, and an independent security review. Until then, do not treat Secure Fields as production-ready. Do not claim replay safety, origin binding, or PCI DSS compliance.
