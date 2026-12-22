# Vanilla JavaScript example

Status: planned, not implemented.

This directory will contain a minimal browser example that uses `@secure-fields/javascript` without a frontend framework.

No example page is present yet. Do not treat this directory as a working encryptor.

When the example is added, it must:

- load the public key over HTTPS
- encrypt only selected fields
- fail closed if encryption fails
- never include a private key
- state that client-side encryption does not protect against XSS or malicious JavaScript
