# secure-fields/laravel

Status: planned, not implemented, and not released.

This directory is reserved for the Laravel integration package. It currently contains no library code, Composer manifest, or service provider.

## Intended role

The Laravel package will add:

- a service provider
- configuration
- a facade
- request integration

It must use `secure-fields/php` for cryptography. It must not reimplement the protocol.

Proposed package identifier: `secure-fields/laravel`

This name is a proposal. It is not a claim that the package is registered.

## Dependency rule

Laravel support is optional. Applications that do not use Laravel should be able to use the PHP core directly.

See [`packages/php`](../php/) and [`specification/`](../../specification/).
