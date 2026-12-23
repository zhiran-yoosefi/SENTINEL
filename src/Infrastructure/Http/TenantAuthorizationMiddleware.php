<?php

declare(strict_types=1);

namespace Sentinel\Infrastructure\Http;

use Closure;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Sentinel\Domain\TenantAccessPolicy;
use Sentinel\Domain\TenantPrincipal;
use Sentinel\Domain\TenantResource;

final readonly class TenantAuthorizationMiddleware implements MiddlewareInterface
{
    /** @var Closure(ServerRequestInterface): ResponseInterface */
    private Closure $unauthorizedResponse;

    /**
     * @param callable(ServerRequestInterface): ResponseInterface $unauthorizedResponse
     */
    public function __construct(
        private TenantAccessPolicy $policy,
        private string $action,
        callable $unauthorizedResponse,
        private string $principalAttribute = 'sentinel.principal',
        private string $resourceAttribute = 'sentinel.resource',
    ) {
        if (preg_match('/^[a-z][a-z0-9_-]*$/', $action) !== 1) {
            throw new \InvalidArgumentException('Authorization action must be a lowercase identifier.');
        }

        $this->unauthorizedResponse = Closure::fromCallable($unauthorizedResponse);
    }

    public function process(
        ServerRequestInterface $request,
        RequestHandlerInterface $handler,
    ): ResponseInterface {
        $principal = $request->getAttribute($this->principalAttribute);
        $resource = $request->getAttribute($this->resourceAttribute);

        if (! $principal instanceof TenantPrincipal || ! $resource instanceof TenantResource) {
            return ($this->unauthorizedResponse)($request);
        }

        if (! $this->policy->allows($principal, $resource, $this->action)) {
            return ($this->unauthorizedResponse)($request);
        }

        return $handler->handle($request);
    }
}
