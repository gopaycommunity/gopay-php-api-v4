<?php

declare(strict_types=1);

namespace GoPay\Payments\Tests\Unit\Http;

use GoPay\Payments\Exception\ErrorCode;
use GoPay\Payments\Exception\GoPaySdkException;
use GoPay\Payments\Http\AuthHandler;
use GoPay\Payments\Http\TokenStore;
use GuzzleHttp\Psr7\HttpFactory;
use GuzzleHttp\Psr7\Response;
use Http\Mock\Client as MockClient;
use PHPUnit\Framework\TestCase;

final class AuthHandlerTest extends TestCase
{
    private MockClient $mockClient;
    private HttpFactory $factory;
    private TokenStore $tokenStore;
    private AuthHandler $handler;

    protected function setUp(): void
    {
        $this->mockClient = new MockClient();
        $this->factory = new HttpFactory();
        $this->tokenStore = new TokenStore();
        $this->handler = new AuthHandler($this->tokenStore);
    }

    public function testInjectAuthAddsBearerToken(): void
    {
        $this->tokenStore->setToken('my-token', 3600);
        $request = $this->factory->createRequest('GET', 'https://example.com/payments/123');
        $injected = $this->handler->injectAuth($request, null);
        $this->assertSame('Bearer my-token', $injected->getHeaderLine('Authorization'));
    }

    public function testInjectAuthSkipsTokenEndpoint(): void
    {
        $request = $this->factory->createRequest('POST', 'https://example.com/oauth2/token');
        // No token set; for the auth endpoint it should NOT throw.
        $injected = $this->handler->injectAuth($request, null);
        $this->assertFalse($injected->hasHeader('Authorization'));
    }

    public function testInjectAuthThrowsWhenThereIsNoTokenAndOnlyAShareableKey(): void
    {
        $this->tokenStore->setShareableKey('sk_test');
        $request = $this->factory->createRequest('GET', 'https://example.com/payments/123');

        try {
            $this->handler->injectAuth($request, null, fn() => $this->fail('No client credentials: nothing to fetch a token with.'));
            $this->fail('Expected GoPaySdkException was not thrown.');
        } catch (GoPaySdkException $e) {
            $this->assertSame(ErrorCode::AuthTokenMissing, $e->errorCode);
        }
    }

    public function testInjectAuthFetchesATokenWhenItWasClearedButCredentialsAreStored(): void
    {
        $this->tokenStore->setShareableKey('sk_test');
        $this->tokenStore->setClientCredentials('client1', 'secret1', 'payment:read');
        $this->tokenStore->setToken('old-token', 3600);
        // What a refresh that failed on a network blip leaves behind.
        $this->tokenStore->clearToken();
        $refreshes = 0;

        $injected = $this->handler->injectAuth(
            $this->factory->createRequest('GET', 'https://example.com/payments/123'),
            null,
            function () use (&$refreshes): void {
                $refreshes++;
                $this->tokenStore->setToken('fresh-token', 3600);
            },
        );

        $this->assertSame(1, $refreshes);
        $this->assertSame('Bearer fresh-token', $injected->getHeaderLine('Authorization'));
    }

    public function testInjectAuthPassesOnTheErrorOfAFailedTokenFetch(): void
    {
        $this->tokenStore->setClientCredentials('client1', 'secret1', 'payment:read');
        $request = $this->factory->createRequest('GET', 'https://example.com/payments/123');

        try {
            $this->handler->injectAuth($request, null, static function (): void {
                throw new GoPaySdkException('[GoPaySDK] Token refresh failed: HTTP 503.', ErrorCode::AuthRefreshFailed);
            });
            $this->fail('Expected GoPaySdkException was not thrown.');
        } catch (GoPaySdkException $e) {
            $this->assertSame(ErrorCode::AuthRefreshFailed, $e->errorCode);
        }
    }

    public function testAFreshTokenRefusedAgainStopsFurtherTokenFetches(): void
    {
        $this->tokenStore->setClientCredentials('client1', 'secret1', 'payment:read');
        $this->tokenStore->setToken('old-token', 3600);
        $this->mockClient->addResponse(new Response(401));
        $this->mockClient->addResponse(new Response(401));
        $request = $this->factory->createRequest('GET', 'https://example.com/payments/123')
            ->withHeader('Authorization', 'Bearer old-token');

        try {
            $this->handler->requestWithRetry($request, $this->mockClient, false, null, fn() => $this->tokenStore->setToken('new-token', 3600));
            $this->fail('Expected GoPaySdkException was not thrown.');
        } catch (GoPaySdkException $e) {
            $this->assertSame(ErrorCode::AuthUnauthorized, $e->errorCode);
        }
        $this->assertTrue($this->tokenStore->isRejected());
        $this->assertTrue($this->tokenStore->hasClientCredentials());

        try {
            $this->handler->injectAuth($request, null, fn() => $this->fail('A refused client must not fetch another token.'));
            $this->fail('Expected GoPaySdkException was not thrown.');
        } catch (GoPaySdkException $e) {
            $this->assertSame(ErrorCode::AuthTokenMissing, $e->errorCode);
            $this->assertStringContainsString('call authenticate() again', $e->getMessage());
        }
    }

    public function testRequestWithRetryRetries401(): void
    {
        $this->tokenStore->setClientCredentials('client1', 'secret1', 'payment:read');
        $this->tokenStore->setToken('old-token', 3600);

        $this->mockClient->addResponse(new Response(401));
        $this->mockClient->addResponse(new Response(200, [], '{}'));

        $request = $this->factory->createRequest('GET', 'https://example.com/payments/123')
            ->withHeader('Authorization', 'Bearer old-token');

        $response = $this->handler->requestWithRetry(
            $request,
            $this->mockClient,
            false,
            null,
            fn() => $this->tokenStore->setToken('new-token', 3600),
        );
        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('new-token', $this->tokenStore->getAccessToken());

        $sentRequests = $this->mockClient->getRequests();
        $this->assertCount(2, $sentRequests);
        $this->assertSame('Bearer new-token', $sentRequests[1]->getHeaderLine('Authorization'));
    }
}
