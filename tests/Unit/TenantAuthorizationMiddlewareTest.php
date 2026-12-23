<?php

declare(strict_types=1);

namespace Sentinel\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Sentinel\Domain\PermissionSet;
use Sentinel\Domain\TenantAccessPolicy;
use Sentinel\Domain\TenantPrincipal;
use Sentinel\Domain\TenantResource;
use Sentinel\Infrastructure\Http\TenantAuthorizationMiddleware;

final class TenantAuthorizationMiddlewareTest extends TestCase
{
    public function test_authorized_request_reaches_the_next_handler(): void
    {
        $request = $this->createMock(ServerRequestInterface::class);
        $principal = new TenantPrincipal('tenant-a', 'user-1', new PermissionSet(['invoices.read']));
        $resource = new TenantResource('tenant-a', 'invoices', 'invoice-1');
        $request->method('getAttribute')->willReturnMap([
            ['sentinel.principal', null, $principal],
            ['sentinel.resource', null, $resource],
        ]);

        $response = $this->createMock(ResponseInterface::class);
        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::once())->method('handle')->with($request)->willReturn($response);

        $middleware = new TenantAuthorizationMiddleware(
            new TenantAccessPolicy(),
            'read',
            static fn (ServerRequestInterface $request): ResponseInterface => throw new \LogicException('Denied response must not be used.'),
        );

        self::assertSame($response, $middleware->process($request, $handler));
    }

    public function test_cross_tenant_request_is_denied_before_the_handler(): void
    {
        $request = $this->createMock(ServerRequestInterface::class);
        $principal = new TenantPrincipal('tenant-a', 'user-1', new PermissionSet(['invoices.read']));
        $resource = new TenantResource('tenant-b', 'invoices', 'invoice-1');
        $request->method('getAttribute')->willReturnMap([
            ['sentinel.principal', null, $principal],
            ['sentinel.resource', null, $resource],
        ]);

        $denied = $this->createMock(ResponseInterface::class);
        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects(self::never())->method('handle');

        $middleware = new TenantAuthorizationMiddleware(
            new TenantAccessPolicy(),
            'read',
            static fn (ServerRequestInterface $request) use ($denied): ResponseInterface => $denied,
        );

        self::assertSame($denied, $middleware->process($request, $handler));
    }
}
