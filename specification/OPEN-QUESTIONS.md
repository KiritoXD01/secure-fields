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

## Unresolved security questions

### Cryptographic scheme

| ID | Status | Question | Why it matters | Current draft |
| --- | --- | --- | --- | --- |
| CQ-04 | OPEN | What is the post-quantum migration path? | X25519 sealed boxes are not post-quantum secure. Captured ciphertext could be decrypted later. | Document the limitation. No migration scheme is specified. |

### Context binding, replay, and substitution

| ID | Status | Question | Why it matters | Current draft |
| --- | --- | --- | --- | --- |
| CQ-05 | PROPOSED | Is the inner envelope field set sufficient? | Without bound context, a ciphertext can be replayed or submitted as a different field or purpose. | Inner fields: `version`, `algorithm`, `key_id`, `field`, `purpose`, `iat`, `exp`, `nonce`, `value`. |
| CQ-06 | OPEN | What is the default replay policy? | Sealed boxes do not prevent replay. Payment and other state-changing operations need stronger reuse detection than low-risk fields. | Enforce expiry. Require nonce uniqueness for high-risk operations. |
| CQ-07 | OPEN | Which field types require a nonce cache, and how long are nonces retained? | A nonce cache is the practical control for replay. Retention and storage location affect both security and operations. | Not specified. |
| CQ-08 | OPEN | What are the default `exp - iat` window and clock-skew allowance? | Too long a window increases replay usefulness. Too short a window causes false rejects. | Clock skew candidate: 60 seconds. Not final. |
| CQ-09 | OPEN | What nonce length should version `"1"` use? | The nonce must be unique and generated with a CSPRNG. Length affects collision risk and payload size. | 16 or 32 random bytes are both candidates. |
| CQ-10 | OPEN | Is `purpose` required for every deployment, and is it application-defined or drawn from a registry? | Weak or missing purpose binding makes cross-context substitution easier. | `purpose` is currently required in the draft envelope. |
| CQ-11 | OPEN | Is additional authenticated context required, such as origin or form identifier? | Field name alone may not distinguish two forms or two applications that share a key. | Not included in the current envelope. |

### Payload format and validation

| ID | Status | Question | Why it matters | Current draft |
| --- | --- | --- | --- | --- |
| CQ-12 | OPEN | What canonical JSON rules apply to the inner envelope? | Interoperability and any future signature or AAD binding depend on stable serialization, including key order and Unicode escaping. | UTF-8 JSON is required. Canonicalization is unspecified. |
| CQ-13 | OPEN | What are the maximum outer JSON, ciphertext, and inner plaintext sizes? | Public-key decryption is expensive. Unbounded payloads create a denial-of-service risk. | Review candidates: 8 KiB outer payload, 4 KiB inner plaintext. Not final. |
| CQ-14 | OPEN | What `key_id` format, length, and character set are allowed? | `key_id` selects the private key. Loose parsing can cause confusion or unexpected key lookup. | Candidate: 1 to 64 characters from `A-Z`, `a-z`, `0-9`, `.`, `_`, and `-`. |
| CQ-15 | OPEN | Should a later version use Base64url without padding? | Standard Base64 is specified for version `"1"`. Form encoding may later prefer Base64url. | Version `"1"` uses standard Base64 with padding. |
| CQ-16 | OPEN | How is the payload represented in `application/x-www-form-urlencoded` versus `application/json` requests? | Ambiguous HTTP representation can cause clients and servers to disagree about what was encrypted. | A protected field may be a JSON member or a serialized JSON string. Exact rules are unspecified. |
| CQ-17 | PROPOSED | Should decryption and validation failures be indistinguishable to the client? | Distinct errors can leak whether a key exists or why decryption failed. | Generic client errors. See [PROTOCOL.md](PROTOCOL.md). |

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

CQ-01 through CQ-03 now have an experimental review outcome. Do not start package implementation until the envelope and validation rules are frozen enough for PHP and JavaScript code. CQ-05, CQ-09, CQ-10, CQ-11, CQ-12, CQ-13, CQ-14, and CQ-16 remain open for a separate review.

### Protocol foundation

1. CQ-01 through CQ-03 are recorded as experimental decisions. Do not treat that record as a frozen protocol or an independent security review.
2. Keep CQ-04 open. Document that X25519 sealed boxes are not post-quantum secure.
3. Close the inner-envelope questions: canonical JSON, nonce length, timestamp window, clock skew, `purpose`, and extra context fields.
4. Close replay policy, including which operations require a nonce cache.
5. Close public-key distribution, `key_id` format, size limits, and HTTP representation.
6. Update [PROTOCOL.md](PROTOCOL.md), [CRYPTOGRAPHY.md](CRYPTOGRAPHY.md), [PAYLOAD.md](PAYLOAD.md), [SECURITY-CONSIDERATIONS.md](SECURITY-CONSIDERATIONS.md), ADR-002, and ADR-003 to match those remaining decisions.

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
