# Security Considerations

Status: **EXPERIMENTAL**. This threat model describes the intended design. CQ-01, CQ-02, and CQ-03 are recorded for protocol version `"1"`. Envelope and validation rules are recorded experimental decisions. It is not an independent security review and not an audit report.

Related documents:

- [PROTOCOL.md](PROTOCOL.md)
- [CRYPTOGRAPHY.md](CRYPTOGRAPHY.md)
- [PAYLOAD.md](PAYLOAD.md)
- [OPEN-QUESTIONS.md](OPEN-QUESTIONS.md)

## What this design is for

Secure Fields is intended to encrypt selected form-field values in the client so that those values are not sent as plaintext to the application backend. The backend holds the private key and decrypts the values.

This is defense in depth on top of HTTPS, authentication, authorization, and input validation.

## What the library can protect against

If implemented correctly and used with HTTPS, the design can reduce exposure of selected field values in places that see request bodies after the browser encrypts them and before trusted backend code decrypts them. Examples include some application logs, debug dumps, and intermediaries that handle application requests after TLS termination.

The design can also detect ciphertext modification, because sealed boxes include an authentication tag. Modified ciphertext should fail decryption.

Version `"1"` does not provide native associated data. Outer `version`, `algorithm`, and `key_id` are not covered by the sealed-box tag. After decryption, the backend must compare the inner envelope with the outer payload and with the expected `field` and `purpose`. That comparison is mandatory protocol validation. It is not cryptographic AAD.

Field name alone is not enough when two operations can share a name. Version `"1"` requires an application-defined `purpose` and an endpoint check. It does not bind HTTP origin, form identifier, or tenant. Putting those values in the envelope would not prove them, because anyone with the public key can encrypt.

These protections apply only to fields that are actually encrypted, only after encryption succeeds, and only while the private key remains secret.

## What the library does not protect against

Secure Fields does not protect against:

- a user or attacker inspecting or modifying code in the browser
- XSS or other malicious JavaScript on the page
- compromised browser extensions
- malware on the client device
- a compromised backend
- theft or misuse of the private key
- a server that decrypts a value and then logs, stores, or mishandles it
- missing HTTPS
- submission of attacker-chosen values encrypted to the public key

A successful decryption proves that someone with the public key produced a well-formed ciphertext for that private key. It does not prove who the sender was, which page origin encrypted the value, or which form produced it.

## Browser inspection

The browser must receive the public key and the encryption code. A user can read both. That is expected.

Browser inspection does not reveal the private key unless the application mistakenly sends it. Developers must never embed private keys, keypairs, or decryption routines that require the private key in frontend code.

Because the user controls the browser, the user can also choose not to encrypt, or can encrypt any value they want. Server-side validation remains mandatory.

## Network interception

HTTPS is mandatory for:

- loading the page and scripts
- fetching the public key
- submitting encrypted payloads

Without HTTPS, an attacker can replace the public key, replace the JavaScript, or read other unprotected fields. Field-level encryption does not repair a broken transport layer.

Even with HTTPS, ciphertext length can reveal approximate plaintext length.

## XSS

If an attacker can run JavaScript on the page, the attacker can read field values before encryption, replace the public key, or send plaintext to another endpoint. Client-side encryption does not mitigate XSS.

Applications that collect sensitive fields still need a strong content security policy, output encoding, and ordinary XSS defenses.

## Malicious JavaScript

The same limit applies to any script that runs with the page's privileges, including compromised first-party bundles, tag managers, and supply-chain attacks on frontend dependencies.

Integrity controls such as Subresource Integrity can reduce some script-replacement risks. They do not make client-side encryption equivalent to a trusted execution environment.

## Compromised backend

The backend decrypts values and therefore sees plaintext. A compromised backend can read every value it is able to decrypt. Secure Fields does not provide end-to-end encryption to a third party that the backend cannot read.

If the design goal is that the application backend must never see a value, this protocol is the wrong tool. That goal requires a different architecture, such as encryption to a key held only by another party.

## Private key compromise

If the private key is stolen, an attacker can decrypt payloads encrypted to the corresponding public key, including previously captured ciphertext.

Required operational controls, which this repository does not yet implement:

- generate keys on trusted systems
- keep private keys out of source control, frontend bundles, logs, and error reports
- restrict key access to the decrypting service
- rotate keys and retire compromised `key_id` values immediately
- treat historical ciphertext as exposed after compromise

## Replay attacks

A captured outer payload can be submitted again unless the server detects reuse.

Experimental version `"1"` includes inner `nonce`, `iat`, and `exp`. Servers must enforce the temporary freshness window: clients set `exp = iat + 300`, and servers allow 60 seconds of clock skew. Clients should encrypt at submit. These controls are application protocol, not a property of sealed boxes.

Expiry is freshness control. It is not replay detection. A captured payload can be replayed until `exp` plus skew unless the application also enforces nonce uniqueness. Presence of a 16-byte envelope nonce does not mean reused nonces are detected.

Replay protection is especially important for payment, account-change, and other state-changing operations. Read-only display of a previously submitted value has a different risk profile.

**OPEN:** the default replay policy, which field types require a nonce cache, and how long nonces are retained.

## Key rotation

Rotation limits the lifetime of a key and supports recovery from suspected compromise.

During rotation, more than one `key_id` may be valid. The server must still bind decryption to the `key_id` in the payload. After retirement, payloads for the old key must fail.

Rotation does not help if the new private key is distributed to clients, or if old ciphertext remains decryptable with a stolen retired key that was not destroyed.

## Payload manipulation

Attackers can modify outer JSON, swap `key_id`, swap `algorithm`, or replace `ciphertext` with another sealed box created from the public key.

The backend must:

- allowlist `version` and `algorithm`
- select keys only by an accepted `key_id`
- decrypt, then verify that the inner envelope matches the outer fields and the expected `field` and `purpose`
- reject a `field` that does not match the request member or parameter name
- reject any failure without falling back to plaintext

Those inner-envelope checks are mandatory protocol validation. They are not cryptographic AAD. Version `"1"` does not claim native associated-data protection, origin binding, or form-identifier binding.

Because anyone with the public key can encrypt, payload manipulation includes creating entirely new ciphertexts. Authorization and business validation cannot be skipped after decryption.

## Denial of service

Public-key decryption is more expensive than reading a plaintext field. Attackers can submit large or numerous invalid payloads.

Experimental version `"1"` mitigations:

- 4096-byte inner plaintext, 4144-byte sealed box, and 8192-byte outer JSON, checked before decryption whenever the check does not require the private key
- rejection of invalid Base64 before decryption where possible
- no expensive work on unknown versions, algorithms, or malformed `key_id` values
- ordinary request rate limits in the deploying application

These size caps are experimental and apply per protected field. They are not a full HTTP request-size policy. Exact rate-limit guidance remains **OPEN**.

## Payment card security considerations

Secure Fields must not be described as a PCI DSS compliance solution.

Important constraints:

- If the merchant or application backend holds the private key, it can decrypt the primary account number (PAN). Encrypted PAN that the merchant can decrypt is still cardholder data in the merchant environment.
- Client-side encryption performed by merchant-controlled JavaScript does not by itself make a merchant eligible for SAQ A. Scope depends on the full payment architecture and on who can decrypt the data.
- Card verification values (CVV, CVC, CID, and equivalent codes) are sensitive authentication data. PCI DSS Requirement 3.3.1 prohibits storing SAD after authorization, even if encrypted.
- Full track data and PIN blocks are also sensitive authentication data and must not be stored after authorization.
- Encrypting CVV for transit to a backend that decrypts it may be useful only as a short-lived transmission control. The decrypted CVV must not be written to databases, logs, queues, analytics, or backups.
- This project should not encourage storage of payment card data. Prefer a PCI-validated payment processor and hosted payment fields when the goal is to keep card data out of the merchant environment.

Payment examples in future documentation must repeat these limits. Whether payment-card examples belong in this library at all remains **OPEN**.

## Public key distribution

The client must obtain the correct backend public key. If an attacker substitutes a different public key, the attacker can decrypt the resulting payloads.

HTTPS protects key download from network attackers when the client authenticates the correct origin. It does not protect against XSS that replaces the key in the page.

**OPEN:** whether implementations should support out-of-band fingerprints, key pinning, or signed key metadata.

## Logging and error handling

Sensitive values can leak through logs even when the protocol is otherwise sound.

- Do not log inner envelopes or decrypted `value` fields.
- Do not log private keys or raw keypairs.
- Do not include plaintext in exception messages.
- Use generic client-facing errors for decryption and validation failure.
- Temporary experimental default: every payload failure is the same HTTP 400 generic error. Do not tell the client whether a key exists, whether a MAC check failed, or why validation failed.

## Implementation status

Experimental PHP, JavaScript, and Laravel implementations are present and unreleased. The Laravel package uses the PHP core. PHP 8.3 remains the backend baseline. The experimental version `"1"` scheme is `crypto_box_seal`. Envelope rules are recorded as experimental decisions. `multipart/form-data` is deferred and is not part of experimental version `"1"`. These considerations must be re-checked during independent security review before 1.0.0. Recording CQ-01 through CQ-03 and the envelope decisions does not complete that review, does not claim replay safety or origin binding, and does not make the project production-ready.
