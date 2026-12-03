<?php

declare(strict_types=1);

namespace GoPay\Payments\Http;

use GoPay\Payments\Exception\ErrorCode;
use GoPay\Payments\Exception\GoPaySdkException;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;

/**
 * Handles OAuth2 bearer-token injection, proactive refresh, and 401 retry.
 *
 * PHP is single-threaded, so no dedup/promise guard for concurrent refreshes
 * is needed (unlike the JS SDK which uses a refreshPromise sentinel).
 *
 * Token refresh is performed via a caller-supplied callable so that the actual
 * HTTP call (and its debug logging) stays inside HttpClient.
 */
final class AuthHandler
{
    private const BEARER_PREFIX = 'Bearer ';

    public function __construct(
        private readonly TokenStore $tokenStore,
    ) {}

    /**
     * Return a new request with the appropriate Authorization header injected.
     * Skips injection for the token endpoint itself. Every other request needs a
     * bearer token: the shareable key is for the client SDKs, never for this one.
     *
     * $refresh fetches a token when there is none but client credentials are stored,
     * as after a refresh that failed on a network blip: see applyBearerToken().
     *
     * @param callable():void|null $refresh
     *
     * @throws GoPaySdkException
     */
    public function injectAuth(
        RequestInterface $request,
        ?RequestOptions $options,
        ?callable $refresh = null,
    ): RequestInterface {
        // Per-request override — used directly without touching the token store.
        if ($options?->accessToken !== null) {
            return $request->withHeader('Authorization', self::BEARER_PREFIX . $options->accessToken);
        }

        // Auth endpoint doesn't get Bearer (it provides Basic credentials itself).
        if (str_ends_with($request->getUri()->getPath(), '/oauth2/token')) {
            return $request;
        }

        return $this->applyBearerToken($request, $refresh);
    }

    /**
     * Apply the stored bearer token, or throw if there is none.
     *
     * A failed refresh clears the token but keeps the client credentials. With
     * credentials stored, a missing token is fetched first, so a long-running worker
     * recovers on its next request instead of failing until it calls authenticate()
     * again. A failed fetch throws the refresh's own error. Without credentials there
     * is nothing to fetch with, and the request fails with AUTH_TOKEN_MISSING. So it
     * does when the API refused the credentials or the scope (TokenStore::reject()):
     * a new token would be refused too, and failing at once spares the token request
     * and the 401 round trips.
     *
     * Proactive refresh of a token about to expire is handled in requestWithRetry()
     * via isExpiringSoon().
     *
     * @param callable():void|null $refresh
     *
     * @throws GoPaySdkException
     */
    private function applyBearerToken(RequestInterface $request, ?callable $refresh): RequestInterface
    {
        $token = $this->tokenStore->getAccessToken();

        $rejected = $this->tokenStore->isRejected();

        if ($token === null && !$rejected && $refresh !== null && $this->tokenStore->hasClientCredentials()) {
            ($refresh)();
            $token = $this->tokenStore->getAccessToken();
        }

        if ($token === null) {
            throw new GoPaySdkException(
                $rejected
                    ? '[GoPaySDK] No access token: the API refused the client credentials or the scope. Fix them and call authenticate() again.'
                    : '[GoPaySDK] No access token available. Call authenticate() first.',
                ErrorCode::AuthTokenMissing,
            );
        }

        return $request->withHeader('Authorization', self::BEARER_PREFIX . $token);
    }

    /**
     * Sends the request and retries exactly once on 401 after refreshing the token.
     *
     * $refresh is a callable that performs the token refresh (provided by HttpClient
     * so the HTTP call and debug logging stay there). It is only invoked when client
     * credentials are available and the request is not the auth endpoint itself.
     *
     * Per-request accessToken overrides bypass both proactive refresh and 401 retry:
     * that token was intentionally chosen by the caller, so the stored token is not
     * the right thing to refresh against.
     *
     * @param callable():void|null $refresh
     *
     * @throws GoPaySdkException
     * @throws \Psr\Http\Client\ClientExceptionInterface
     */
    public function requestWithRetry(
        RequestInterface $request,
        ClientInterface $client,
        bool $isAuthRequest = false,
        ?RequestOptions $options = null,
        ?callable $refresh = null,
    ): \Psr\Http\Message\ResponseInterface {
        $hasOverride = $options?->accessToken !== null;

        // Proactive refresh — skip when request carries a per-request token override.
        if (!$isAuthRequest && !$hasOverride && $this->tokenStore->isExpiringSoon() && $this->tokenStore->hasClientCredentials() && $refresh !== null) {
            ($refresh)();
            $token = $this->tokenStore->getAccessToken();
            if ($token !== null) {
                $request = $request->withHeader('Authorization', self::BEARER_PREFIX . $token);
            }
        }

        $response = $client->sendRequest($request);

        // Short-circuit: not a 401, auth endpoint, per-request override, or no credentials.
        if ($response->getStatusCode() !== 401 || $isAuthRequest || $hasOverride || !$this->tokenStore->hasClientCredentials() || $refresh === null) {
            return $response;
        }

        ($refresh)();

        $freshToken = $this->tokenStore->getAccessToken();
        if ($freshToken === null) {
            return $response;
        }

        $retryRequest = $request->withHeader('Authorization', self::BEARER_PREFIX . $freshToken);
        $retryResponse = $client->sendRequest($retryRequest);

        if ($retryResponse->getStatusCode() === 401) {
            // Persistent auth failure: even a fresh token is refused, typically for a
            // missing scope. Later requests fail at once instead of fetching tokens the
            // API refuses too, until authenticate() runs again.
            $this->tokenStore->reject();
            throw new GoPaySdkException(
                '[GoPaySDK] Request unauthorized after token refresh. Check OAuth2 scopes.',
                ErrorCode::AuthUnauthorized,
            );
        }

        return $retryResponse;
    }
}
