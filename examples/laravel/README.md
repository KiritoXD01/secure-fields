# Laravel example

Status: planned, not implemented.

This directory will contain a Laravel example that uses `secure-fields/laravel` on top of `secure-fields/php`.

No example application is present yet. Do not treat this directory as a working integration.

When the example is added, it must:

- load the private key from Laravel configuration or secret storage
- never expose the private key to Blade views or frontend bundles
- decrypt request payloads through the PHP core
- keep validation and authorization in application code after decryption
