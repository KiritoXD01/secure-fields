# Open Questions and Next Work

This file is the working list of unresolved security decisions and suggested implementation tasks. Use it to pick up later work without reconstructing the review from the other specification documents.

Secure Fields is experimental and not security-audited. Unresolved items stay open until the related specification text and architecture decision records are updated. Recorded experimental decisions are listed separately and are not an independent security review.

Related documents:

- [PROTOCOL.md](PROTOCOL.md)
- [CRYPTOGRAPHY.md](CRYPTOGRAPHY.md)
- [PAYLOAD.md](PAYLOAD.md)
- [SECURITY-CONSIDERATIONS.md](SECURITY-CONSIDERATIONS.md)
- [adr/ADR-002-cryptographic-scheme-evaluation.md](adr/ADR-002-cryptographic-scheme-evaluation.md)
- [adr/ADR-003-payload-format.md](adr/ADR-003-payload-format.md)
- [../ROADMAP.md](../ROADMAP.md)

When an item is resolved:

1. Record the decision in the relevant specification document.
2. Update the matching ADR if the decision changes protocol or payload design.
3. Mark the item resolved in this file, with the date and a short rationale.

## Resolved experimental decisions

These decisions were recorded on 2026-12-23. They apply to experimental protocol version `"1"`. They are not an independent security review, do not freeze the protocol, and do not make Secure Fields production-ready.

| ID | Status | Decision | Rationale |
| --- | --- | --- | --- |
| CQ-01 | RESOLVED | Experimental version `"1"` uses `crypto_box_seal`. | PHP 8.3 Sodium and libsodium.js both provide sealed boxes. The decision remains experimental and not audited. See [CRYPTOGRAPHY.md](CRYPTOGRAPHY.md) and ADR-002. |
| CQ-02 | RESOLVED | Native associated data is not mandatory for version `"1"`. Inner-envelope binding is mandatory protocol validation and must not be called AAD. | Sealed boxes have no associated-data API. Outer fields remain unbound by the Poly1305 tag. After decryption, the backend must compare inner and outer values and reject unexpected `field` or `purpose` values. |
| CQ-03 | RESOLVED | If sealed boxes later fail review, the replacement candidate is HPKE Base mode. Do not implement HPKE now. | HPKE Base mode can provide `info` and native associated data. It is not available in PHP 8.3 Sodium or libsodium.js. `crypto_kem` plus AEAD is not the recorded replacement. PHP 8.3 remains the backend baseline. |
| CQ-05 | RESOLVED | Experimental version `"1"` inner envelopes contain exactly `version`, `algorithm`, `key_id`, `field`, `purpose`, `iat`, `exp`, `nonce`, and `value`. All are required. Unknown members are invalid. | This set supports post-decryption checks for outer-field substitution, field swapping, purpose swapping, and freshness. It does not authenticate the sender or prove origin. See [PAYLOAD.md](PAYLOAD.md) and ADR-003. |
| CQ-09 | RESOLVED | Envelope `nonce` is 16 CSPRNG bytes, encoded with standard Base64 and padding. | 16 bytes is enough unique-identifier entropy for form submissions and keeps payloads small. This nonce is not the sealed-box nonce. Presence of `nonce` is not replay detection. |
| CQ-10 | RESOLVED | `purpose` is required for every deployment. It is application-defined and endpoint-checked. There is no protocol registry. `form-field` is only an example. | A required purpose lets two operations that share a field name refuse each other's ciphertexts. A registry is unnecessary for a local application context string. |
| CQ-11 | RESOLVED | Version `"1"` does not add origin, form identifier, audience, tenant, or similar extra context fields. | Extra envelope fields would not prove origin or form identity. Colliding forms are separated by `purpose`. Keys must not be shared across applications. |
| CQ-12 | RESOLVED in part | Parse and reject rules are frozen, including explicit duplicate-name detection. Canonical inner-JSON bytes remain open. | Sealed boxes decrypt first, then parse JSON, so interoperability needs shared reject rules more than one canonical serialization. See the remaining CQ-12 item below. |
| CQ-13 | RESOLVED | Experimental limits are 4096-byte inner plaintext, 4144-byte sealed box, and 8192-byte outer JSON. | Public-key decryption must be bounded. These caps fit ordinary sensitive form fields. |
| CQ-14 | RESOLVED | `key_id` is 1 to 64 characters from `A-Z`, `a-z`, `0-9`, `.`, `_`, and `-`. Matching is exact and case-sensitive. | A restricted identifier is easy to parse, safe to log, and hard to confuse with a path or Base64 blob. |
| CQ-16 | RESOLVED | `application/json` carries the outer payload as an object member. `application/x-www-form-urlencoded` carries it as a serialized JSON string. Inner `field` matches the request name. `multipart/form-data` is deferred and is not part of experimental version `"1"`. | One representation per content type keeps clients and servers from disagreeing about what was encrypted. Multipart needs a later decision. |

## Temporary experimental defaults

These defaults were recorded on 2026-12-23 so experimental validators have numbers and behavior. They are not a final replay policy or a completed error-handling review.

| ID | Status | Temporary default | Rationale |
| --- | --- | --- | --- |
| CQ-08 | TEMPORARY | Clients set `exp = iat + 300`. Servers accept `1 <= exp - iat <= 300` with 60 seconds of clock skew. Encrypt at submit. | Validators need a window. Expiry is freshness control, not replay detection. |
| CQ-17 | TEMPORARY | Decryption and validation failures are indistinguishable HTTP 400 generic errors, with body `{"error":"invalid_payload"}`. | Distinct client errors can leak whether a key exists or why decryption failed. Version `"1"` does not claim timing-attack resistance. |

## Unresolved security questions

### Cryptographic scheme

| ID | Status | Question | Why it matters | Current draft |
| --- | --- | --- | --- | --- |
| CQ-04 | OPEN | What is the post-quantum migration path? | X25519 sealed boxes are not post-quantum secure. Captured ciphertext could be decrypted later. | Document the limitation. No migration scheme is specified. |

### Context binding, replay, and substitution

| ID | Status | Question | Why it matters | Current draft |
| --- | --- | --- | --- | --- |
| CQ-06 | OPEN | What is the default replay policy? | Sealed boxes do not prevent replay. Payment and other state-changing operations need stronger reuse detection than low-risk fields. | Temporary expiry checks are recorded. Require nonce uniqueness for high-risk operations. Do not claim replay safety. |
| CQ-07 | OPEN | Which field types require a nonce cache, and how long are nonces retained? | A nonce cache is the practical control for replay. Retention and storage location affect both security and operations. | Envelope nonce length is recorded. Cache policy is not specified. |
| CQ-08 | OPEN | What are the final `exp - iat` window and clock-skew allowance? | Too long a window increases replay usefulness. Too short a window causes false rejects. | Temporary experimental defaults: 300 seconds and 60 seconds. Not a final decision. |

### Payload format and validation

| ID | Status | Question | Why it matters | Current draft |
| --- | --- | --- | --- | --- |
| CQ-12 | OPEN | What canonical JSON byte encoding, if any, applies to the inner envelope? | A later design that hashes, signs, or passes the serialized envelope as associated data would need stable bytes, including key order and Unicode escaping. | Parse and reject rules are recorded. Canonical inner-JSON bytes remain unspecified. |
| CQ-15 | OPEN | Should a later version use Base64url without padding? | Standard Base64 is specified for version `"1"`. Form encoding may later prefer Base64url. | Version `"1"` uses standard Base64 with padding. |
| CQ-17 | OPEN | Should the temporary generic-error default become the final client-error rule? | Distinct errors can leak whether a key exists or why decryption failed. | Temporary experimental default: indistinguishable HTTP 400 generic errors. See [PROTOCOL.md](PROTOCOL.md). |

`multipart/form-data` is deferred. It is not part of experimental version `"1"`. CQ-16 records the JSON and form-urlencoded representations only.

### Keys, rotation, and public-key distribution

| ID | Status | Question | Why it matters | Current draft |
| --- | --- | --- | --- | --- |
| CQ-18 | OPEN | How should the client authenticate the public key beyond trusting the HTTPS origin? | If an attacker substitutes a public key, the attacker can decrypt the resulting payloads. HTTPS does not stop XSS from replacing the key in the page. | Fetch the public key over HTTPS. Stronger authenticity is unspecified. |
| CQ-19 | OPEN | Should implementations support out-of-band fingerprints, key pinning, or signed key metadata? | These controls can reduce key-substitution risk, but they also change the developer experience. | Not specified. |
| CQ-20 | OPEN | Is version negotiation a dedicated metadata document or part of the public-key response? | Clients must know which protocol versions and keys the server currently accepts. | The server publishes accepted versions. The document shape is unspecified. |
| CQ-21 | OPEN | What key storage format should backends use, and is HSM or KMS integration in scope for the first packages? | Private-key handling is the highest-value operational control. A weak default format makes leakage more likely. | Keep the private key on trusted backend infrastructure. Format is unspecified. |
| CQ-22 | OPEN | What is the default rotation overlap window, and how long do retired keys remain decrypt-only? | Overlap avoids breaking in-flight forms. A long decrypt-only period extends the impact of a stolen retired key. | Introduce a new `key_id`, accept both keys briefly, then reject the retired key. Durations are unspecified. |
| CQ-23 | OPEN | What is the emergency rotation procedure after private-key compromise? | Compromise exposes previously captured ciphertext. Rotation must be immediate and operationally clear. | Retire the `key_id` immediately. Detailed procedure is unspecified. |

### Product and compliance scope

| ID | Status | Question | Why it matters | Current draft |
| --- | --- | --- | --- | --- |
| CQ-24 | OPEN | Should payment-card examples appear in this library at all? | If the application backend holds the private key, it can decrypt PAN and remains in PCI DSS scope. CVV must not be stored after authorization, even encrypted. | Payment examples must repeat those limits. Inclusion of such examples is undecided. |
| CQ-25 | OPEN | What rate limits belong in the protocol guidance versus the deploying application? | Attackers can submit many invalid payloads and force expensive decryption attempts. | Size limits and ordinary request rate limits are required. Exact guidance is unspecified. |

## Suggested next implementations

CQ-01 through CQ-03 and the experimental envelope decisions now have a review outcome. Recording those decisions does not freeze the protocol, does not authorize treating Secure Fields as production-ready, and does not complete an independent security review. Package implementation is still not started in this repository. PHP and JavaScript code, when later authorized, should follow the recorded envelope and validation rules. CQ-04, CQ-06, CQ-07, remaining CQ-12 canonical bytes, deferred multipart, and the other operational questions stay open.

### Protocol foundation

1. CQ-01 through CQ-03 and the experimental envelope decisions are recorded. Do not treat that record as a frozen protocol or an independent security review.
2. Keep CQ-04 open. Document that X25519 sealed boxes are not post-quantum secure.
3. Canonical inner-JSON bytes remain open under CQ-12. Do not require one serialization for version `"1"` unless a later design needs it.
4. Close replay policy, including which operations require a nonce cache. Temporary expiry defaults are not replay safety.
5. Close public-key distribution and the remaining operational key questions. `key_id` format and size limits are recorded. `multipart/form-data` remains deferred.
6. Keep [PROTOCOL.md](PROTOCOL.md), [CRYPTOGRAPHY.md](CRYPTOGRAPHY.md), [PAYLOAD.md](PAYLOAD.md), [SECURITY-CONSIDERATIONS.md](SECURITY-CONSIDERATIONS.md), ADR-002, and ADR-003 aligned with later accepted decisions.

### 0.2.0 — PHP core

Package: `secure-fields/php`. Namespace: `SecureFields\`. Independent of Laravel.

1. Add Composer metadata, PSR-4 autoloading, PHPUnit, and PHPStan.
2. Implement key generation and public-key export.
3. Implement decryption and payload validation against the accepted envelope rules.
4. Fail closed on unknown versions, algorithms, keys, and malformed payloads.
5. Add tests for success, mismatch, expiry, replay, size limits, and generic errors.
6. Keep private keys out of Git, logs, and examples.

### 0.3.0 — JavaScript SDK

Package: `@secure-fields/javascript`. Independent of frontend frameworks.

1. Add npm metadata, TypeScript support, ESLint, Prettier, and Vitest.
2. Retrieve and parse the public-key metadata document.
3. Build the inner envelope and encrypt selected fields with libsodium.js.
4. Integrate with forms while preserving ordinary submit behavior.
5. Fail closed: never submit protected plaintext after an encryption failure.
6. Prevent accidental double encryption and handle dynamic fields.
7. Add tests that produce payloads the PHP core can decrypt.

### 0.4.0 — Laravel integration

Package: `secure-fields/laravel`. Must use the PHP core.

1. Add a service provider and configuration for keys and accepted `key_id` values.
2. Add a facade or equivalent application API.
3. Integrate request decryption without exposing the private key to views or frontend bundles.
4. Keep authorization and business validation in application code after decryption.

### Interoperability and release preparation

1. Add cross-language tests in [`tests/interoperability/`](../tests/interoperability/).
2. Cover Base64 compatibility, inner/outer mismatches, and rejection cases.
3. Write vanilla PHP, vanilla JavaScript, and Laravel examples only after the corresponding packages exist.
4. Complete documentation for the accepted protocol.
5. Commission an independent security review before 1.0.0.

## Out of scope for the next implementation pass

- Publishing packages
- Creating GitHub releases
- Claiming PCI DSS compliance
- Shipping a private key or decryption capability to the browser
- Implementing custom cryptographic algorithms
