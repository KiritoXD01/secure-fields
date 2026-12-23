# ADR-002: Cryptographic scheme evaluation

## Status

Accepted for the experimental protocol

This decision is experimental and not audited. It is not an independent security review and does not make Secure Fields production-ready. CQ-04 remains open.

## Context

The initial candidate was libsodium sealed boxes (`crypto_box_seal`), using X25519 and XSalsa20-Poly1305, implemented in PHP through the Sodium extension and in JavaScript through libsodium.js.

That candidate was evaluated against payload size, sender authentication, replay, substitution, integrity, key rotation, key identification, versioning, associated data, and PHP/JavaScript compatibility.

The project must not invent cryptographic algorithms. PHP 8.3 remains the backend baseline. PHP 8.3 Sodium provides sealed boxes. It does not provide HPKE or `crypto_kem`.

## Decision

For experimental protocol version `"1"`:

- CQ-01: use `crypto_box_seal`.
- CQ-02: native associated data is not mandatory. Inner-envelope binding is mandatory protocol validation and must not be called AAD.
- CQ-03: if sealed boxes later fail review, the replacement candidate is HPKE Base mode. Do not implement HPKE now.

Conditions:

- Use library sealed-box APIs only. Do not reimplement X25519, XSalsa20, Poly1305, or BLAKE2b.
- Treat sealed boxes as confidentiality and ciphertext-integrity protection, not as sender authentication.
- Bind `version`, `algorithm`, `key_id`, `field`, `purpose`, timestamps, and `nonce` in an inner envelope because sealed boxes have no associated-data API.
- Require HTTPS, server-side validation, and explicit replay controls.
- Keep PHP 8.3 as the backend baseline.

Sealed boxes are acceptable for expected form-field sizes. They are not sufficient as a complete protocol by themselves.

libsodium currently recommends `crypto_kem` plus authenticated encryption for new recipient-encryption protocols. That guidance remains relevant. It is not the recorded version `"1"` construction, and it is not the recorded replacement candidate.

## Alternatives considered

- **HPKE (RFC 9180) Base mode.** Recorded replacement candidate if sealed boxes later fail review. Better AAD and standardization story. Base mode is also anonymous. Not available in PHP 8.3 Sodium or libsodium.js. Would add libraries and interop work. Not implemented for version `"1"`.
- **`crypto_kem` plus AEAD.** Matches current libsodium advice for new recipient encryption. Not available in PHP 8.3 Sodium. Still needs a full protocol specification. Not selected as the replacement candidate.
- **`crypto_box` with client identity keys.** Authenticates a client key, but requires a long-term secret in the browser.
- **Shared secret shipped to JavaScript.** The browser can extract the secret. Rejected.
- **TLS only.** Mandatory, but does not meet the field-level goal of reducing plaintext exposure after encryption and before backend decryption.

## Consequences

- Specification documents must describe sealed-box limitations in precise language.
- Version `"1"` must not claim native associated data, sender authentication, replay protection, or post-quantum security.
- Implementations, when written, must use PHP 8.3 Sodium and libsodium.js for the experimental scheme.
- A later decision may replace sealed boxes with HPKE Base mode and bump the protocol version.
- No production security claim can rest on this ADR. Independent security review is still required before 1.0.0.
