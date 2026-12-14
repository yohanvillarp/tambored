<?php

declare(strict_types=1);

namespace TamboRed\Sitepackage\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class PublicPageTimingMiddleware implements MiddlewareInterface
{
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if (!in_array($request->getMethod(), ['GET', 'HEAD'], true)
            || $request->getCookieParams() !== []
            || $request->getUri()->getQuery() !== ''
            || $request->hasHeader('Authorization')) {
            return $handler->handle($request);
        }

        $start = hrtime(true);
        $response = $handler->handle($request);
        if ($response->getStatusCode() !== 200
            || !str_starts_with($response->getHeaderLine('Content-Type'), 'text/html')) {
            return $response;
        }

        return $response->withAddedHeader('Server-Timing', sprintf('typo3;dur=%.2F', (hrtime(true) - $start) / 1e6));
    }
}
