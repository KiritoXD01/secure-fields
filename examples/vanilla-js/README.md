# Vanilla JavaScript example

Status: planned as a standalone sample. A combined local client-server page now lives in [`../client-server/`](../client-server/).

This directory will contain a minimal browser example that uses `@secure-fields/javascript` without a frontend framework.

No example page is present in this directory yet. Do not treat this directory as a working encryptor. The working browser flow is documented in the client-server example and must be run locally.

When the example is added, it must:

- load the public key over HTTPS
- encrypt only selected fields
- fail closed if encryption fails
- never include a private key
- state that client-side encryption does not protect against XSS or malicious JavaScript
