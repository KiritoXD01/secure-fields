<?php

declare(strict_types=1);

/*
 * Experimental Laravel configuration for Secure Fields.
 *
 * Private key material belongs in environment variables or backend secret
 * storage. Never commit keypairs, never send them to views or frontend bundles.
 *
 * This package is unpublished, unaudited, and not production-ready.
 */

return [
    /*
     * Accepted backend keys, keyed by key_id.
     *
     * Each entry may supply:
     * - keypair: Base64 of the 64-byte combined keypair
     * - keypair_path: readable file containing that Base64 value
     * - retired: true to reject the key for decryption
     *
     * Prefer keypair_path or a secret manager over inlining values.
     */
    'keys' => [
        // 'key_01' => [
        //     'keypair' => env('SECURE_FIELDS_KEYPAIR'),
        //     'keypair_path' => env('SECURE_FIELDS_KEYPAIR_PATH'),
        //     'retired' => false,
        // ],
    ],

    /*
     * key_id published by the experimental public-key route.
     * Must name a configured, non-retired key.
     */
    'active_key_id' => env('SECURE_FIELDS_ACTIVE_KEY_ID'),

    /*
     * Optional default field => purpose map for the secure-fields middleware.
     * Route middleware parameters override this map when present.
     */
    'protected_fields' => [
        // 'account_number' => 'checkout.account',
    ],

    'routes' => [
        'public_key' => [
            'enabled' => true,
            'path' => 'secure-fields/public-key',
            'middleware' => [],
        ],
    ],
];
