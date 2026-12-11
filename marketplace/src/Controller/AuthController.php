<?php

namespace App\Controller;

use App\Service\AvailabilityCache;
use App\Service\ListingRepository;
use App\Service\TokenVerifier;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Demo of the OAuth 2.0 authorization code flow against Keycloak: /auth/login sends the browser to the realm,
 * /auth/callback swaps the code for a token, verifies it and shows the listings with their cached availability.
 */
final class AuthController
{
    public function __construct(
        private readonly HttpClientInterface $http,
        private readonly TokenVerifier $verifier,
        private readonly ListingRepository $listings,
        private readonly AvailabilityCache $availability,
        private readonly string $keycloakPublicUrl,
        private readonly string $keycloakInternalUrl,
        private readonly string $oidcClientId,
    ) {
    }

    #[Route('/auth/login', name: 'auth_login', methods: ['GET'])]
    public function login(Request $request): RedirectResponse
    {
        return new RedirectResponse($this->keycloakPublicUrl.'/protocol/openid-connect/auth?'.http_build_query([
            'client_id' => $this->oidcClientId,
            'response_type' => 'code',
            'scope' => 'openid',
            'redirect_uri' => $this->callbackUrl($request),
        ]));
    }

    #[Route('/auth/callback', name: 'auth_callback', methods: ['GET'])]
    public function callback(Request $request): Response
    {
        $token = $this->http->request('POST', $this->keycloakInternalUrl.'/protocol/openid-connect/token', ['body' => [
            'grant_type' => 'authorization_code',
            'client_id' => $this->oidcClientId,
            'code' => (string) $request->query->get('code'),
            'redirect_uri' => $this->callbackUrl($request),
        ]])->toArray();
        $claims = $this->verifier->verify($token['access_token']);

        $rows = '';
        foreach ($this->listings->all() as $l) {
            $a = $this->availability->get((int) $l['id']);
            $rows .= sprintf('<tr><td>%d</td><td>%s</td><td>%s</td><td>%.2f</td><td>%d</td><td class="%s">%s</td></tr>',
                $l['id'], htmlspecialchars($l['title']), htmlspecialchars($l['city']), $l['price'] / 100, count($a['booked']), $a['cache'], $a['cache']);
        }
        $e = fn ($v) => htmlspecialchars((string) $v);
        $html = <<<HTML
            <!doctype html><html><head><meta charset="utf-8"><title>Signed in</title><style>
            body{font:15px system-ui;margin:28px;color:#1f2328} table{border-collapse:collapse;margin-top:12px}
            td,th{border:1px solid #d0d7de;padding:6px 12px;text-align:left} th{background:#f6f8fa}
            .ok{color:#1a7f37;font-weight:600} .hit{color:#1a7f37} .miss{color:#9a6700} code{background:#f6f8fa;padding:2px 5px}
            </style></head><body>
            <h2>Marketplace API: signed in through Keycloak</h2>
            <p class="ok">Authorization code exchanged; access token verified against the realm JWKS (RS256).</p>
            <p>User <code>{$e($claims['preferred_username'] ?? '')}</code>, roles <code>{$e(implode(', ', TokenVerifier::roles($claims)))}</code>,
            issuer <code>{$e($claims['iss'])}</code>, client <code>{$e($claims['azp'] ?? '')}</code>, expires in {$e($claims['exp'] - time())} s</p>
            <h3>Listings and availability (Redis cache over MySQL)</h3>
            <table><tr><th>id</th><th>title</th><th>city</th><th>price / night (EUR)</th><th>booked ranges</th><th>cache</th></tr>{$rows}</table>
            </body></html>
            HTML;

        return new Response($html);
    }

    private function callbackUrl(Request $request): string
    {
        return $request->getSchemeAndHttpHost().'/auth/callback';
    }
}
