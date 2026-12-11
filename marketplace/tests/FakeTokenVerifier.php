<?php

namespace App\Tests;

use App\Service\TokenVerifier;

/** Test-only stand-in for Keycloak: the token "test" is an admin. */
final class FakeTokenVerifier extends TokenVerifier
{
    public function __construct(string $jwksUrl) // bound like the real verifier; never called
    {
    }

    public function verify(string $jwt): array
    {
        if ('test' !== $jwt) {
            throw new \UnexpectedValueException('unknown test token');
        }

        return ['preferred_username' => 'admin', 'realm_access' => ['roles' => ['admin']], 'iss' => 'test/realms/marketplace'];
    }
}
