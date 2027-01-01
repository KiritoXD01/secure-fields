<?php

declare(strict_types=1);

namespace SecureFields\Laravel\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use SecureFields\Exception\InvalidPayloadException;
use SecureFields\Http\GenericError;
use SecureFields\Laravel\SecureFieldsManager;
use Symfony\Component\HttpFoundation\Response;

/**
 * Request integration that decrypts configured fields through the PHP core.
 *
 * Recovered values replace ciphertext on the request. Authorization and
 * business validation remain in application code. multipart/form-data is
 * rejected because it is deferred in protocol version "1".
 */
final class DecryptSecureFields
{
    public function __construct(
        private readonly SecureFieldsManager $secureFields,
    ) {
    }

    /**
     * @param Closure(Request): Response $next
     */
    public function handle(Request $request, Closure $next, string ...$fields): Response
    {
        try {
            $purposes = $this->purposes(array_values($fields));
            $this->secureFields->decryptAndReplace($request, $purposes);
        } catch (InvalidPayloadException) {
            return new JsonResponse(GenericError::payload(), GenericError::status());
        }

        return $next($request);
    }

    /**
     * @param list<string> $fields
     * @return array<string, string>
     */
    private function purposes(array $fields): array
    {
        if ($fields === []) {
            $defaults = $this->secureFields->defaultProtectedFields();
            if ($defaults === []) {
                throw new InvalidPayloadException('missing_protected_fields');
            }

            return $defaults;
        }

        $purposes = [];
        foreach ($fields as $parameter) {
            $parts = explode('=', $parameter, 2);
            if (count($parts) !== 2 || $parts[0] === '' || $parts[1] === '') {
                throw new InvalidPayloadException('invalid_middleware_parameter');
            }
            $purposes[$parts[0]] = $parts[1];
        }

        return $purposes;
    }
}
