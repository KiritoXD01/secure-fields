# ADR-002: Cryptographic scheme evaluation

## Status

Proposed

This decision is not final. Security review is still required.

## Context

The initial candidate is libsodium sealed boxes (`crypto_box_seal`), using X25519 and XSalsa20-Poly1305, implemented in PHP through the Sodium extension and in JavaScript through libsodium.js.

That candidate must be evaluated against payload size, sender authentication, replay, substitution, integrity, key rotation, key identification, versioning, associated data, and PHP/JavaScript compatibility.

The project must not invent cryptographic algorithms.

## Decision

For protocol version `"1"`, sealed boxes remain the **PROPOSED** candidate, with these conditions:

- Use library sealed-box APIs only. Do not reimplement X25519, XSalsa20, Poly1305, or BLAKE2b.
- Treat sealed boxes as confidentiality and ciphertext-integrity protection, not as sender authentication.
- Bind `version`, `algorithm`, `key_id`, `field`, `purpose`, timestamps, and `nonce` in an inner envelope because sealed boxes have no associated-data API.
- Require HTTPS, server-side validation, and explicit replay controls.
- Keep HPKE Base mode and `crypto_kem` plus AEAD as **OPEN** alternatives if review requires native AAD or a construction aligned with current libsodium guidance for new protocols.

Sealed boxes are acceptable for expected form-field sizes. They are not sufficient as a complete protocol by themselves.

## Alternatives considered

- **HPKE (RFC 9180) Base mode.** Better AAD and standardization story. Not available in PHP 8.3 Sodium. Would add libraries and interop work.
- **`crypto_kem` plus AEAD.** Matches current libsodium advice for new recipient encryption. Not available in PHP 8.3 Sodium. Still needs a full protocol specification.
- **`crypto_box` with client identity keys.** Authenticates a client key, but requires a long-term secret in the browser.
- **Shared secret shipped to JavaScript.** The browser can extract the secret. Rejected.
- **TLS only.** Mandatory, but does not meet the field-level goal of reducing plaintext exposure after encryption and before backend decryption.

## Consequences

- Specification documents must describe sealed-box limitations in precise language.
- Implementations, when written, must use PHP Sodium and libsodium.js for the proposed scheme.
- A later accepted decision may replace sealed boxes and bump the protocol version.
- No production security claim can rest on this ADR while its status is Proposed.
