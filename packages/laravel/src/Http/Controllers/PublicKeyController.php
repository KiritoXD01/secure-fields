<?php

declare(strict_types=1);

namespace SecureFields\Laravel\Http\Controllers;

use Illuminate\Http\JsonResponse;
use SecureFields\Exception\InvalidPayloadException;
use SecureFields\Http\GenericError;
use SecureFields\Laravel\SecureFieldsManager;

/**
 * Serves experimental public-key metadata. The private key is never included.
 */
final class PublicKeyController
{
    public function __invoke(SecureFieldsManager $secureFields): JsonResponse
    {
        try {
            return new JsonResponse($secureFields->publicMetadata());
        } catch (InvalidPayloadException) {
            return new JsonResponse(GenericError::payload(), GenericError::status());
        }
    }
}
