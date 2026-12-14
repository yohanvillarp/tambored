<?php

declare(strict_types=1);

namespace TamboRed\Sitepackage\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Http\Response;
use TYPO3\CMS\Core\Site\Entity\Site;

final class RobotsMiddleware implements MiddlewareInterface
{
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $site = $request->getAttribute('site');
        if ($request->getUri()->getPath() !== '/robots.txt'
            || !in_array($request->getMethod(), ['GET', 'HEAD'], true)
            || !$site instanceof Site) {
            return $handler->handle($request);
        }

        $content = Environment::getContext()->isProduction()
            ? "User-agent: *\nDisallow: /typo3/\nDisallow: /cauce/api/\n\nSitemap: "
                . rtrim((string)$site->getBase(), '/') . "/sitemap.xml\n"
            : "User-agent: *\nDisallow: /\n";
        $response = new Response('php://temp', 200, ['Content-Type' => 'text/plain; charset=utf-8']);
        if ($request->getMethod() === 'GET') {
            $response->getBody()->write($content);
        }
        return $response;
    }
}
