# Laravel example

Status: the experimental Laravel package exists in [`packages/laravel`](../../packages/laravel/). A full sample application is not present in this directory yet.

Use the package README to try the service provider, configuration, facade, and request integration against a local Laravel app. The package is unpublished, unaudited, and not production-ready.

When a dedicated example application is added, it must:

- load the private key from Laravel configuration or secret storage
- never expose the private key to Blade views or frontend bundles
- decrypt request payloads through the PHP core
- keep validation and authorization in application code after decryption
- reject `multipart/form-data` while that representation remains deferred
