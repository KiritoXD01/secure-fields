# Vanilla PHP example

Status: planned, not implemented.

This directory will contain a minimal PHP example that uses `secure-fields/php` without Laravel.

No example application is present yet. Do not treat this directory as a working decryptor.

When the example is added, it must:

- keep the private key outside the web root and out of Git
- publish only the public key
- decrypt payloads with the PHP core
- reject invalid payloads without falling back to plaintext
- avoid logging sensitive field values
