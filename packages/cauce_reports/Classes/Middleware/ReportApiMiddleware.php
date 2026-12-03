<?php

declare(strict_types=1);

namespace Cauce\Reports\Middleware;

use Cauce\Ai\Runtime\OperationService;
use Cauce\Reports\Image\ImageInspector;
use Cauce\Reports\Image\ImageRejected;
use Cauce\Reports\Service\ReportWorkflow;
use Cauce\Reports\Service\WorkflowException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use TYPO3\CMS\Core\Http\JsonResponse;

final class ReportApiMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly ReportWorkflow $workflow,
        private readonly OperationService $operations,
        private readonly ImageInspector $images,
    ) {}

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $path = $request->getUri()->getPath();
        if (!str_starts_with($path, '/cauce/api/')) {
            return $handler->handle($request);
        }
        if ($request->getMethod() === 'POST' && !$this->sameOrigin($request)) {
            return new JsonResponse(['error' => 'origin'], 403);
        }
        try {
            return match ($request->getMethod() . ' ' . $path) {
                'POST /cauce/api/reports/analyze' => $this->analyze($request),
                'POST /cauce/api/reports' => $this->submit($request),
                'GET /cauce/api/reports/public' => new JsonResponse(['reports' => $this->workflow->publicReports()]),
                'GET /cauce/api/indicators' => new JsonResponse($this->workflow->indicators()),
                default => new JsonResponse(['error' => 'not_found'], 404),
            };
        } catch (WorkflowException | ImageRejected $exception) {
            return new JsonResponse(['error' => $exception->getMessage()], 400);
        }
    }

    private function analyze(ServerRequestInterface $request): JsonResponse
    {
        $payload = $this->json($request);
        $scope = $payload['scope'] ?? null;
        if ($scope !== 'participacion' && $scope !== 'ambiente') {
            throw new WorkflowException('invalid_scope');
        }
        $image = $this->images->reencode((string)($payload['imageBase64'] ?? ''));
        $result = $this->operations->run('image.classify', [
            'scope' => $scope,
            'note' => (string)($payload['note'] ?? ''),
            'imageSha256' => $image['sha256'],
        ]);
        return new JsonResponse($result->toArray());
    }

    private function submit(ServerRequestInterface $request): JsonResponse
    {
        $created = $this->workflow->submit($this->json($request));
        return new JsonResponse($created, 201);
    }

    private function sameOrigin(ServerRequestInterface $request): bool
    {
        $origin = $request->getHeaderLine('Origin');
        if ($origin === '') {
            return true;
        }
        $host = parse_url($origin, PHP_URL_HOST);
        return is_string($host) && strcasecmp($host, $request->getUri()->getHost()) === 0;
    }

    /**
     * @return array<string, mixed>
     */
    private function json(ServerRequestInterface $request): array
    {
        $decoded = json_decode((string)$request->getBody(), true);
        if (!is_array($decoded)) {
            throw new WorkflowException('invalid_json');
        }
        return $decoded;
    }
}
