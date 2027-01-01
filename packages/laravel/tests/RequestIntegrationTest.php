<?php

declare(strict_types=1);

namespace SecureFields\Laravel\Tests;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use SecureFields\Laravel\Facades\SecureFields;
use SecureFields\Laravel\Tests\Support\EncryptsFixtures;

final class RequestIntegrationTest extends TestCase
{
    use EncryptsFixtures;

    protected function defineRoutes($router): void
    {
        Route::post('/checkout', function (Request $request) {
            $decrypted = SecureFields::decryptAndReplace($request, [
                'account_number' => 'checkout.account',
            ]);

            $validated = $request->validate([
                'account_number' => ['required', 'string'],
                'note' => ['nullable', 'string'],
            ]);

            return [
                'account_number' => $validated['account_number'],
                'note' => $validated['note'] ?? null,
                'field' => $decrypted['account_number']->field,
            ];
        });

        Route::post('/middleware-checkout', function (Request $request) {
            $validated = $request->validate([
                'account_number' => ['required', 'string'],
            ]);

            return [
                'account_number' => $validated['account_number'],
                'recovered' => $request->attributes->get('secure_fields')['account_number']->value,
            ];
        })->middleware('secure-fields:account_number=checkout.account');

        Route::post('/default-middleware-checkout', function (Request $request) {
            return [
                'account_number' => $request->input('account_number'),
            ];
        })->middleware('secure-fields');
    }

    public function testDecryptsJsonRequestAndLeavesValidationToTheApplication(): void
    {
        $payload = json_decode($this->encryptAccountNumber($this->keyPair), true, 512, JSON_THROW_ON_ERROR);

        $this->postJson('/checkout', [
            'note' => 'demo-note',
            'account_number' => $payload,
        ])->assertOk()->assertExactJson([
            'account_number' => 'fake-account-0001',
            'note' => 'demo-note',
            'field' => 'account_number',
        ]);
    }

    public function testDecryptsFormUrlencodedRequest(): void
    {
        $payload = $this->encryptAccountNumber($this->keyPair);
        $body = 'note=' . rawurlencode('demo-note') . '&account_number=' . rawurlencode($payload);

        $this->call(
            'POST',
            '/checkout',
            [
                'note' => 'demo-note',
                'account_number' => $payload,
            ],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/x-www-form-urlencoded',
                'HTTP_ACCEPT' => 'application/json',
            ],
            $body,
        )->assertOk()->assertJson([
            'account_number' => 'fake-account-0001',
            'note' => 'demo-note',
        ]);
    }

    public function testMiddlewareReplacesCiphertextBeforeControllerValidation(): void
    {
        $payload = json_decode($this->encryptAccountNumber($this->keyPair), true, 512, JSON_THROW_ON_ERROR);

        $this->postJson('/middleware-checkout', [
            'account_number' => $payload,
        ])->assertOk()->assertExactJson([
            'account_number' => 'fake-account-0001',
            'recovered' => 'fake-account-0001',
        ]);
    }

    public function testDefaultMiddlewareUsesConfiguredProtectedFields(): void
    {
        $payload = json_decode($this->encryptAccountNumber($this->keyPair), true, 512, JSON_THROW_ON_ERROR);

        $this->postJson('/default-middleware-checkout', [
            'account_number' => $payload,
        ])->assertOk()->assertExactJson([
            'account_number' => 'fake-account-0001',
        ]);
    }

    public function testRejectsInvalidPayloadWithGenericError(): void
    {
        $this->postJson('/checkout', [
            'account_number' => [
                'version' => '1',
                'algorithm' => 'crypto_box_seal',
                'key_id' => 'key_01',
                'ciphertext' => 'not-valid',
            ],
        ])->assertStatus(400)->assertExactJson(['error' => 'invalid_payload']);
    }

    public function testRejectsMultipart(): void
    {
        $this->call(
            'POST',
            '/middleware-checkout',
            ['account_number' => 'irrelevant'],
            [],
            [],
            [
                'CONTENT_TYPE' => 'multipart/form-data; boundary=abc',
                'HTTP_ACCEPT' => 'application/json',
            ],
            'irrelevant',
        )->assertStatus(400)->assertExactJson(['error' => 'invalid_payload']);
    }

    public function testRejectsPlaintextJsonStringRepresentation(): void
    {
        $this->postJson('/checkout', [
            'account_number' => $this->encryptAccountNumber($this->keyPair),
        ])->assertStatus(400)->assertExactJson(['error' => 'invalid_payload']);
    }
}
