<?php

namespace App\Service;

use Firebase\JWT\JWK;
use Firebase\JWT\JWT;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/** Verifies Keycloak access tokens (RS256) against the realm's JWKS, cached for five minutes. */
class TokenVerifier
{
    public function __construct(
        private readonly HttpClientInterface $http,
        private readonly CacheInterface $cache,
        private readonly string $jwksUrl,
    ) {
    }

    /** @return array<string,mixed> the verified claims */
    public function verify(string $jwt): array
    {
        $jwks = $this->cache->get('keycloak_jwks', function (ItemInterface $item): array {
            $item->expiresAfter(300);

            return $this->http->request('GET', $this->jwksUrl)->toArray();
        });
        $claims = (array) JWT::decode($jwt, JWK::parseKeySet($jwks, 'RS256'));
        if (!str_ends_with((string) ($claims['iss'] ?? ''), '/realms/marketplace')) {
            throw new \UnexpectedValueException('token from another realm');
        }

        return json_decode(json_encode($claims), true);
    }

    /** @return list<string> */
    public static function roles(array $claims): array
    {
        return array_values(array_intersect(['partner', 'admin'], $claims['realm_access']['roles'] ?? []));
    }
}
