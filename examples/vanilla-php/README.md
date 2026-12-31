# Vanilla PHP example

Status: planned as a standalone sample. A combined local client-server page now lives in [`../client-server/`](../client-server/).

This directory will contain a minimal PHP example that uses `secure-fields/php` without Laravel.

No example application is present in this directory yet. Do not treat this directory as a working decryptor. The working decrypt path is documented in the client-server example and must be run locally.

When the example is added, it must:

- keep the private key outside the web root and out of Git
- publish only the public key
- decrypt payloads with the PHP core
- reject invalid payloads without falling back to plaintext
- avoid logging sensitive field values
