<?php

declare(strict_types=1);

namespace Open9\Cpe\Transport\OAuth;

use Open9\Cpe\Core\Contracts\Clock;
use Open9\Cpe\Core\Exception\CpeException;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;

/**
 * OAuth clientessol. El manual GRE declara Content-Type JSON y cuerpo form-urlencoded;
 * se envía formulario, sin declarar el contrato HTTP como probado en vivo.
 */
final class OAuthTokenProvider
{
    public function __construct(
        private ClientInterface $http,
        private RequestFactoryInterface $requests,
        private StreamFactoryInterface $streams,
        private Clock $clock,
        private TokenCache $cache,
        private int $expiryMarginSeconds = 60,
        private string $tokenBaseUrl = 'https://api-seguridad.sunat.gob.pe/v1/clientessol',
        private string $queryTokenBaseUrl = 'https://api-seguridad.sunat.gob.pe/v1/clientesextranet',
    ) {
    }

    public function get(OAuthCredentials $credentials): AccessToken
    {
        $cached = $this->cache->get($credentials->cacheKey());
        if ($cached !== null && !$cached->isExpiredAt($this->clock->now(), $this->expiryMarginSeconds)) {
            return $cached;
        }

        $token = $this->request($credentials);
        $this->cache->put($token);

        return $token;
    }

    public function invalidate(OAuthCredentials $credentials): void
    {
        $this->cache->forget($credentials->cacheKey());
    }

    private function request(OAuthCredentials $credentials): AccessToken
    {
        $query = $credentials->scope() === ServiceScope::IntegratedQuery;
        $base = $query ? $this->queryTokenBaseUrl : $this->tokenBaseUrl;
        $url = rtrim($base, '/') . '/' . rawurlencode($credentials->clientId()) . '/oauth2/token/';
        $fields = [
            'grant_type' => $query ? 'client_credentials' : 'password',
            'scope' => $query
                ? 'https://api.sunat.gob.pe/v1/contribuyente/contribuyentes'
                : $credentials->scope()->value,
            'client_id' => $credentials->clientId(),
            'client_secret' => $credentials->clientSecret(),
        ];
        if (!$query) {
            $fields['username'] = $credentials->username();
            $fields['password'] = $credentials->solPassword();
        }
        $body = http_build_query($fields, '', '&', PHP_QUERY_RFC3986);

        $request = $this->requests->createRequest('POST', $url)
            ->withHeader('Content-Type', 'application/x-www-form-urlencoded')
            ->withHeader('Accept', 'application/json')
            ->withBody($this->streams->createStream($body));

        try {
            $response = $this->http->sendRequest($request);
        } catch (\Psr\Http\Client\ClientExceptionInterface) {
            throw new CpeException('Fallo de red durante la autenticación OAuth.');
        }
        if ($response->getStatusCode() !== 200) {
            throw new CpeException('OAuth respondió HTTP ' . $response->getStatusCode() . '.');
        }

        $decoded = json_decode((string) $response->getBody(), true);
        if (
            !is_array($decoded)
            || !is_string($decoded['access_token'] ?? null)
            || trim($decoded['access_token']) === ''
            || !is_int($decoded['expires_in'] ?? null) && !is_string($decoded['expires_in'] ?? null)
            || filter_var($decoded['expires_in'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false
        ) {
            throw new CpeException('La respuesta OAuth no contiene access_token/expires_in.');
        }

        $expiresIn = (int) $decoded['expires_in'];
        $expiresAt = $this->clock->now()->modify('+' . $expiresIn . ' seconds');
        $type = is_string($decoded['token_type'] ?? null) ? $decoded['token_type'] : 'Bearer';

        return new AccessToken((string) $decoded['access_token'], $type, $expiresAt, $credentials->cacheKey());
    }
}
