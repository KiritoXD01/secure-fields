# Interoperability tests

Status: planned, not implemented.

This directory will contain tests that prove language implementations speak the same protocol.

No interoperability suite is present yet.

When implementations exist, these tests should cover at least:

- PHP decryption of JavaScript sealed-box payloads
- matching Base64 encoding of public keys and ciphertext
- inner and outer envelope validation
- rejection of unknown versions and algorithms
- rejection of `key_id` mismatches
- rejection of field or purpose mismatches
- rejection of expired or replayed payloads according to the accepted policy
- failure without plaintext fallback

Tests must use generated test keys and fake field values only.
