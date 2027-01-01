# secure-fields/laravel

Status: **experimental implementation in this repository**. The package is not released, not independently reviewed, and not production-ready.

This directory contains the Laravel integration. It depends on [`secure-fields/php`](../php/) for key handling, decryption, and payload validation. It does not reimplement cryptography.

## Role

The Laravel package adds:

- a service provider
- configuration for backend keys and accepted `key_id` values
- a facade
- request decryption for experimental `application/json` and `application/x-www-form-urlencoded` bodies
- an optional public-key metadata route

Package identifier: `secure-fields/laravel`

Namespace: `SecureFields\Laravel\`

These names are repository identifiers. They are not a claim that the package is published.

Laravel support is optional. Applications that do not use Laravel can keep using the PHP core directly.

## Requirements

- PHP 8.3 or later
- Sodium extension
- Laravel 12 or 13
- The local `secure-fields/php` package from this repository

`multipart/form-data` remains deferred and is rejected.

## Local development install

Packages are not published. From a clone of this repository:

```bash
composer install --working-dir=packages/laravel
```

In a Laravel application that vendors this repository, require the local path packages. Do not run `composer require secure-fields/laravel` as if it were on Packagist.

Publish the configuration:

```bash
php artisan vendor:publish --tag=secure-fields-config
```

Generate a backend keypair and store the printed value in environment or secret storage. Do not commit it, log it, or send it to a browser:

```bash
php artisan secure-fields:generate-key key_01
```

Example environment values, using placeholders only:

```env
SECURE_FIELDS_ACTIVE_KEY_ID=key_01
SECURE_FIELDS_KEYPAIR_PATH=storage/app/secure-fields/key_01.keypair
```

The key file must stay outside the web root and out of Git.

## Experimental API

The application must supply `purpose`. Successful decryption does not authenticate the sender, prove origin, or detect replay.

Facade:

```php
use SecureFields\Laravel\Facades\SecureFields;

$metadata = SecureFields::publicMetadata();

$decrypted = SecureFields::decrypt($payload, 'account_number', 'checkout.account');
```

Request helper, then ordinary Laravel validation:

```php
use Illuminate\Http\Request;
use SecureFields\Laravel\Facades\SecureFields;

public function store(Request $request)
{
    SecureFields::decryptAndReplace($request, [
        'account_number' => 'checkout.account',
    ]);

    $validated = $request->validate([
        'account_number' => ['required', 'string'],
    ]);

    return $validated;
}
```

Middleware:

```php
Route::post('/checkout', CheckoutController::class)
    ->middleware('secure-fields:account_number=checkout.account');
```

The middleware replaces ciphertext on the request with recovered values. Authorization and business validation remain in application code.

The default public-key route is `GET /secure-fields/public-key`. It returns the temporary experimental metadata document from the PHP core. It never includes the private key.

On decryption or configuration failure, the package returns the temporary generic error HTTP 400 `{"error":"invalid_payload"}`. Distinct failure causes must not be returned to clients.

## Security limits

This package uses the PHP core. It does not implement custom cryptography.

It does **not** provide:

- replay safety
- origin binding
- sender authentication
- PCI DSS compliance
- production readiness

Do not log decrypted values, inner envelopes, or private keys. Do not pass key material to Blade views or frontend bundles.

HTTPS remains mandatory. Client-side encryption is not a substitute for transport security.

## Development

```bash
composer install
composer test
composer stan
composer cs
```

See [`specification/`](../../specification/) for the experimental protocol.
