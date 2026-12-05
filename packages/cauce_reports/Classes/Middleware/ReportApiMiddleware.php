<?php

declare(strict_types=1);

namespace Cauce\Reports\Middleware;

use Cauce\Ai\Runtime\OperationService;
use Cauce\Reports\Domain\ReportEvidence;
use Cauce\Reports\Image\ImageInspector;
use Cauce\Reports\Image\ImageRejected;
use Cauce\Reports\Service\CommuniqueService;
use Cauce\Reports\Service\ReportWorkflow;
use Cauce\Reports\Service\WorkflowException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use TYPO3\CMS\Core\Http\JsonResponse;
use TYPO3\CMS\Core\Http\Response;
use TYPO3\CMS\Core\Http\Stream;

final class ReportApiMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly ReportWorkflow $workflow,
        private readonly CommuniqueService $communiques,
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
            $exact = $request->getMethod() . ' ' . $path;
            $routed = match ($exact) {
                'POST /cauce/api/reports/analyze' => $this->analyze($request),
                'POST /cauce/api/reports' => $this->submit($request),
                'POST /cauce/api/audio/transcribe' => $this->transcribe($request),
                'POST /cauce/api/reports/segment' => $this->segment($request),
                'GET /cauce/api/reports/public' => new JsonResponse(['reports' => $this->workflow->publicReports()]),
                'GET /cauce/api/communiques' => new JsonResponse(['communiques' => $this->communiques->published()]),
                'GET /cauce/api/indicators' => new JsonResponse($this->workflow->indicators()),
                'GET /cauce/api/documents' => new JsonResponse(['documents' => $this->workflow->documents()]),
                'GET /cauce/api/procedures' => new JsonResponse(['procedures' => $this->workflow->procedures()]),
                'GET /cauce/api/attractions' => new JsonResponse(['attractions' => $this->workflow->attractions()]),
                default => null,
            };
            if ($routed !== null) {
                return $routed;
            }
            if ($request->getMethod() === 'GET' && preg_match('#^/cauce/api/reports/([A-Za-z0-9-]+)$#', $path, $match) === 1) {
                return new JsonResponse($this->workflow->publicDetail($match[1]));
            }
            if ($request->getMethod() === 'GET' && preg_match('#^/cauce/api/reports/([A-Za-z0-9-]+)/evidence/(before|after)$#', $path, $match) === 1) {
                return $this->bytes($this->workflow->publicEvidence($match[1], $match[2]));
            }
            if ($request->getMethod() === 'GET' && preg_match('#^/cauce/api/documents/([a-z0-9-]+)/file$#', $path, $match) === 1) {
                return $this->bytes($this->workflow->documentFile($match[1]));
            }
            return new JsonResponse(['error' => 'not_found'], 404);
        } catch (WorkflowException | ImageRejected $exception) {
            return new JsonResponse(['error' => $exception->getMessage()], $exception->getMessage() === 'unknown_report' ? 404 : 400);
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
        $note = is_string($payload['note'] ?? null) ? $payload['note'] : '';
        $result = $this->workflow->analyzeImage($scope, $note, $image);
        return new JsonResponse($result->toArray() + ['evidenceRejected' => ReportEvidence::isClearlyUnrelated($result)]);
    }

    private function transcribe(ServerRequestInterface $request): JsonResponse
    {
        $payload = $this->json($request);
        $binary = base64_decode((string)($payload['audioBase64'] ?? ''), true);
        if ($binary === false || $binary === '' || strlen($binary) > 2_000_000) {
            throw new WorkflowException('invalid_audio');
        }
        $result = $this->operations->run('audio.transcribe', [
            'audioSha256' => hash('sha256', $binary),
            'mime' => (string)($payload['mime'] ?? ''),
        ]);
        return new JsonResponse($result->toArray());
    }

    private function segment(ServerRequestInterface $request): JsonResponse
    {
        $payload = $this->json($request);
        $image = $this->images->reencode((string)($payload['imageBase64'] ?? ''));
        $result = $this->operations->run('image.segment', [
            'prompt' => (string)($payload['prompt'] ?? 'incidencia'),
            'imageSha256' => $image['sha256'],
            'imageBase64' => base64_encode($image['bytes']),
        ]);
        return new JsonResponse($result->toArray());
    }

    /**
     * @param array{bytes: string, mime: string} $file
     */
    private function bytes(array $file): Response
    {
        $stream = new Stream('php://temp', 'wb+');
        $stream->write($file['bytes']);
        $stream->rewind();
        return new Response($stream, 200, [
            'Content-Type' => $file['mime'],
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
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
