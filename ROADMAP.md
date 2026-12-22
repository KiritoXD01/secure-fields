# Roadmap

Secure Fields is experimental and not security-audited. Dates are not committed. Cryptographic decisions remain **PROPOSED** until they complete security review.

## 0.1.0 — Protocol Foundation

- Cryptographic design
- Protocol specification
- Payload format
- Threat model

Status: in progress. Draft documents exist in [`specification/`](specification/). Decisions that still need review are marked `PROPOSED` or `OPEN`. The working list is [`specification/OPEN-QUESTIONS.md`](specification/OPEN-QUESTIONS.md).

## 0.2.0 — PHP Core

- Key generation
- Public key export
- Encryption and decryption primitives where appropriate
- Payload validation
- Tests

The PHP core must work independently of Laravel. Package identifier: `secure-fields/php`. Namespace: `SecureFields\`.

## 0.3.0 — JavaScript SDK

- Public key retrieval
- Field encryption
- Form integration
- Tests

The JavaScript SDK must work independently of frontend frameworks. Package identifier: `@secure-fields/javascript`.

## 0.4.0 — Laravel Integration

- Service provider
- Configuration
- Facade
- Request integration

Package identifier: `secure-fields/laravel`. This package must depend on the PHP core rather than reimplementing cryptography.

## 1.0.0 — Stable Release

- Interoperability tests
- Documentation
- Independent security review
- Stable protocol

A stable release requires a frozen protocol version, published interoperability results, and an independent security review. Until then, do not treat Secure Fields as production-ready.
