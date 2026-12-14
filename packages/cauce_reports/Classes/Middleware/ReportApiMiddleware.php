<?php

declare(strict_types=1);

namespace Cauce\Reports\Middleware;

use Cauce\Ai\Runtime\AiMode;
use Cauce\Ai\Runtime\OperationService;
use Cauce\Ai\Runtime\OperationResult;
use Cauce\Reports\Audio\AudioNormalizer;
use Cauce\Reports\Domain\ReportEvidence;
use Cauce\Reports\Image\ImageInspector;
use Cauce\Reports\Image\ImageRejected;
use Cauce\Reports\Service\CitizenReportSpace;
use Cauce\Reports\Service\CommuniqueService;
use Cauce\Reports\Service\ReportWorkflow;
use Cauce\Reports\Service\PortalAssistance;
use Cauce\Reports\Service\PrivateTrackingLimit;
use Cauce\Reports\Service\PossibleDuplicate;
use Cauce\Reports\Service\PublishedResourceSearch;
use Cauce\Reports\Service\WorkflowException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use TYPO3\CMS\Core\Http\JsonResponse;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Http\Response;
use TYPO3\CMS\Core\Http\Stream;
use TYPO3\CMS\Core\Utility\GeneralUtility;

final class ReportApiMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly ReportWorkflow $workflow,
        private readonly CommuniqueService $communiques,
        private readonly OperationService $operations,
        private readonly ImageInspector $images,
        private readonly AudioNormalizer $audio,
        private readonly PortalAssistance $assistance,
        private readonly AiMode $mode,
        private readonly PrivateTrackingLimit $privateTrackingLimit,
        private readonly PublishedResourceSearch $resourceSearch,
        private readonly CitizenReportSpace $citizenSpace,
    ) {}

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $path = $request->getUri()->getPath();
        if (!str_starts_with($path, '/cauce/api/')) {
            return $handler->handle($request);
        }
        if (str_starts_with($path, '/cauce/api/citizen/')) {
            if (!$this->citizenSpace->isParticipa($request)) {
                return new JsonResponse(['error' => 'not_found'], 404, ['Cache-Control' => 'private, no-store']);
            }
            if ($request->getMethod() === 'POST' && !$this->trustedCitizenPost($request)) {
                return new JsonResponse(['error' => 'origin'], 403, ['Cache-Control' => 'private, no-store']);
            }
        }
        if ($request->getMethod() === 'POST' && !$this->sameOrigin($request)) {
            return new JsonResponse(['error' => 'origin'], 403);
        }
        try {
            $exact = $request->getMethod() . ' ' . $path;
            if (in_array($exact, [
                'POST /cauce/api/reports/analyze', 'POST /cauce/api/reports/segment',
                'POST /cauce/api/audio/transcribe', 'POST /cauce/api/procedures/guide',
            ], true) && !$this->privateTrackingLimit->consume(GeneralUtility::getIndpEnv('REMOTE_ADDR'), 'ai:' . $path, 12)) {
                return new JsonResponse(['error' => 'limit', 'fallback' => true], 429, [
                    'Cache-Control' => 'private, no-store', 'Retry-After' => '60',
                ]);
            }
            $routed = match ($exact) {
                'POST /cauce/api/reports/analyze' => $this->analyze($request),
                'POST /cauce/api/reports' => $this->submit($request),
                'POST /cauce/api/reports/receipt' => $this->receipt($request),
                'POST /cauce/api/reports/receipt/clarify' => $this->receipt($request, clarify: true),
                'GET /cauce/api/citizen/session' => $this->citizenSession($request),
                'POST /cauce/api/citizen/login' => $this->citizenLogin($request),
                'POST /cauce/api/citizen/logout' => $this->citizenLogout($request),
                'GET /cauce/api/citizen/reports' => $this->citizenReports($request),
                'POST /cauce/api/citizen/reports/claim' => $this->citizenClaim($request),
                'POST /cauce/api/citizen/reports/clarify' => $this->citizenClarify($request),
                'POST /cauce/api/assist' => $this->resourceSearch($request),
                'POST /cauce/api/audio/transcribe' => $this->transcribe($request),
                'POST /cauce/api/procedures/guide' => $this->guide($request),
                'POST /cauce/api/reports/segment' => $this->segment($request),
                'GET /cauce/api/reports/public' => new JsonResponse(['reports' => $this->workflow->publicReports($request->getQueryParams()['scope'] ?? null)]),
                'GET /cauce/api/reports/comparison' => new JsonResponse(['reports' => $this->workflow->comparisonReports()], 200, ['Cache-Control' => 'private, no-store']),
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
            if ($request->getMethod() === 'GET' && preg_match('#^/cauce/api/communiques/([A-Za-z0-9-]{1,32})(?:/([1-9][0-9]{0,9}))?$#D', $path, $match) === 1) {
                $communique = $this->communiques->published($match[1], isset($match[2]) ? (int)$match[2] : null)[0] ?? null;
                return $communique === null
                    ? new JsonResponse(['error' => 'not_found'], 404)
                    : new JsonResponse(['communique' => $communique]);
            }
            if ($request->getMethod() === 'GET' && preg_match('#^/cauce/api/reports/([A-Za-z0-9-]+)$#', $path, $match) === 1) {
                return new JsonResponse($this->workflow->publicDetail($match[1], ($request->getQueryParams()['scenario'] ?? '') === 'synthetic'));
            }
            if ($request->getMethod() === 'GET' && preg_match('#^/cauce/api/reports/([A-Za-z0-9-]+)/evidence/(before|after)$#', $path, $match) === 1) {
                return $this->bytes($this->workflow->publicEvidence($match[1], $match[2]));
            }
            if ($request->getMethod() === 'GET' && preg_match('#^/cauce/api/documents/([a-z0-9-]+)/file$#', $path, $match) === 1) {
                return $this->bytes($this->workflow->documentFile($match[1]));
            }
            if ($request->getMethod() === 'GET' && preg_match('#^/cauce/api/documents/([a-z0-9-]+)/annex/([1-9][0-9]{0,9})$#', $path, $match) === 1) {
                return $this->bytes($this->workflow->documentFile($match[1], (int)$match[2]));
            }
            return new JsonResponse(['error' => 'not_found'], 404);
        } catch (WorkflowException | ImageRejected $exception) {
            return new JsonResponse(['error' => $exception->getMessage()], $exception->getMessage() === 'unknown_report' ? 404 : 400,
                ['Cache-Control' => 'private, no-store']);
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
        try {
            $wav = $this->audio->wav($payload['audioBase64'] ?? null, $payload['mime'] ?? null);
        } catch (WorkflowException $exception) {
            throw $exception;
        } catch (\RuntimeException) {
            return $this->aiResponse(OperationResult::fallback($this->mode->name(), 0, 'audio_conversion_unavailable')->toArray());
        }
        $result = $this->operations->run('audio.transcribe', [
            'audioSha256' => hash('sha256', $wav),
            'wavBase64' => base64_encode($wav),
        ]);
        return $this->aiResponse($result->toArray());
    }

    private function guide(ServerRequestInterface $request): JsonResponse
    {
        return $this->aiResponse($this->assistance->guide($this->json($request)['query'] ?? null));
    }

    private function aiResponse(array $payload): JsonResponse
    {
        return new JsonResponse($payload, 200, ['Cache-Control' => 'private, no-store']);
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
        $headers = ['Cache-Control' => 'private, no-store', 'Vary' => 'Cookie'];
        $citizen = $this->citizenSpace->currentUser($request);
        if ($citizen !== null && !$this->trustedCitizenPost($request)) {
            return new JsonResponse(['error' => 'origin'], 403, $headers);
        }
        try {
            $created = $this->workflow->submit($this->json($request), false, $citizen['uid'] ?? 0);
        } catch (PossibleDuplicate $exception) {
            return new JsonResponse(['error' => 'possible_duplicate', 'duplicateConfirmation' => $exception->confirmation], 409, $headers);
        } catch (WorkflowException $exception) {
            return new JsonResponse(['error' => $exception->getMessage()], $exception->getMessage() === 'submission_conflict' ? 409 : 400, $headers);
        }
        $created['savedToAccount'] = ($citizen['uid'] ?? 0) > 0;
        return new JsonResponse($created, $created['replayed'] ? 200 : 201, $headers);
    }

    private function citizenSession(ServerRequestInterface $request): JsonResponse
    {
        $headers = ['Cache-Control' => 'private, no-store', 'Vary' => 'Cookie'];
        $user = $this->citizenSpace->currentUser($request);
        if ($user === null) {
            return new JsonResponse(['authenticated' => false], 200, $headers);
        }
        return new JsonResponse([
            'authenticated' => true,
            'username' => $user['username'],
            'name' => $user['name'],
        ], 200, $headers);
    }

    private function citizenLogin(ServerRequestInterface $request): JsonResponse
    {
        $headers = ['Cache-Control' => 'private, no-store', 'Vary' => 'Cookie'];
        if (!$this->privateTrackingLimit->consume(GeneralUtility::getIndpEnv('REMOTE_ADDR'), 'citizen:login', 8)) {
            return new JsonResponse(['error' => 'limit'], 429, $headers + ['Retry-After' => '60']);
        }
        $data = $this->json($request);
        $user = $this->citizenSpace->authenticate(
            $request,
            (string)($data['username'] ?? ''),
            (string)($data['password'] ?? ''),
        );
        if ($user === null) {
            return new JsonResponse(['error' => 'invalid_credentials'], 401, $headers);
        }
        return new JsonResponse([
            'authenticated' => true,
            'username' => $user['username'],
            'name' => $user['name'],
        ], 200, $headers);
    }

    private function citizenLogout(ServerRequestInterface $request): JsonResponse
    {
        $this->citizenSpace->logout($request);
        return new JsonResponse(['authenticated' => false], 200, ['Cache-Control' => 'private, no-store', 'Vary' => 'Cookie']);
    }

    private function citizenReports(ServerRequestInterface $request): JsonResponse
    {
        $headers = ['Cache-Control' => 'private, no-store', 'Vary' => 'Cookie'];
        $user = $this->citizenSpace->currentUser($request);
        if ($user === null) {
            return new JsonResponse(['error' => 'unauthorized'], 401, $headers);
        }
        return new JsonResponse(['reports' => $this->citizenSpace->listForUser($user['uid'])], 200, $headers);
    }

    private function citizenClaim(ServerRequestInterface $request): JsonResponse
    {
        $headers = ['Cache-Control' => 'private, no-store', 'Vary' => 'Cookie'];
        $user = $this->citizenSpace->currentUser($request);
        if ($user === null) {
            return new JsonResponse(['error' => 'unauthorized'], 401, $headers);
        }
        if (!$this->privateTrackingLimit->consume(GeneralUtility::getIndpEnv('REMOTE_ADDR'), 'citizen:claim', 10)) {
            return new JsonResponse(['error' => 'limit'], 429, $headers + ['Retry-After' => '60']);
        }
        $data = $this->json($request);
        $claimed = $this->citizenSpace->claimByReceipt($user['uid'], (string)($data['token'] ?? ''));
        return new JsonResponse($claimed, 200, $headers);
    }

    private function citizenClarify(ServerRequestInterface $request): JsonResponse
    {
        $headers = ['Cache-Control' => 'private, no-store', 'Vary' => 'Cookie'];
        $user = $this->citizenSpace->currentUser($request);
        if ($user === null) {
            return new JsonResponse(['error' => 'unauthorized'], 401, $headers);
        }
        if (!$this->privateTrackingLimit->consume((string)$user['uid'], 'citizen:clarify', 10)) {
            return new JsonResponse(['error' => 'limit'], 429, $headers + ['Retry-After' => '60']);
        }
        $data = $this->json($request);
        if (!is_int($data['reportUid'] ?? null) || !is_string($data['note'] ?? null)) {
            return new JsonResponse(['error' => 'invalid_clarification'], 400, $headers);
        }
        $recorded = $this->citizenSpace->clarifyOwned($user['uid'], $data['reportUid'], $data['note']);
        return new JsonResponse($recorded, 200, $headers);
    }

    private function resourceSearch(ServerRequestInterface $request): JsonResponse
    {
        $headers = ['Cache-Control' => 'private, no-store'];
        if (!$this->privateTrackingLimit->consume(GeneralUtility::getIndpEnv('REMOTE_ADDR'), 'assistance')) {
            return new JsonResponse(['error' => 'limit'], 429, $headers + ['Retry-After' => '60']);
        }
        $body = $request->getBody()->read(4097);
        $data = strlen($body) <= 4096 ? json_decode($body, true) : null;
        if (!is_string($data['scope'] ?? null) || !is_string($data['query'] ?? null)) {
            return new JsonResponse(['error' => 'invalid_query'], 400, $headers);
        }
        $portal = null;
        if (($data['portalOnly'] ?? false) === true) {
            $site = $request->getAttribute('site');
            if (!$site instanceof \TYPO3\CMS\Core\Site\Entity\Site || $data['scope'] !== 'cauce') {
                return new JsonResponse(['error' => 'invalid_scope'], 400, $headers);
            }
            $portal = $site->getIdentifier();
        }
        $result = $this->resourceSearch->search(
            $data['scope'], trim($data['query']), ($data['assisted'] ?? false) === true,
            is_int($data['visitMinutes'] ?? null) ? $data['visitMinutes'] : 0,
            ($data['landOnly'] ?? false) === true,
            $portal,
        );
        return new JsonResponse($result, 200, $headers);
    }

    private function receipt(ServerRequestInterface $request, bool $clarify = false): JsonResponse
    {
        $headers = ['Cache-Control' => 'private, no-store'];
        $address = GeneralUtility::getIndpEnv('REMOTE_ADDR');
        if (!$this->privateTrackingLimit->consume($address)) {
            return new JsonResponse(['error' => 'limit'], 429, $headers + ['Retry-After' => '60']);
        }
        $cap = $clarify ? 4096 : 256;
        $body = $request->getBody()->read($cap + 1);
        $data = strlen($body) <= $cap ? json_decode($body, true) : null;
        $token = is_string($data['receiptToken'] ?? null) ? $data['receiptToken'] : '';
        try {
            $status = $clarify
                ? $this->workflow->addPrivateClarification($token, is_string($data['note'] ?? null) ? $data['note'] : '')
                : $this->workflow->privateStatus($token);
        } catch (WorkflowException $exception) {
            $code = $exception->getMessage();
            return new JsonResponse(['error' => $code], $code === 'clarification_not_requested' ? 409 : 400, $headers);
        }
        return $status === null
            ? new JsonResponse(['error' => 'receipt_not_available'], 404, $headers)
            : new JsonResponse($status, 200, $headers);
    }

    private function trustedCitizenPost(ServerRequestInterface $request): bool
    {
        $site = $request->getAttribute('site');
        if (!$site instanceof Site || strtolower(trim(explode(';', $request->getHeaderLine('Content-Type'), 2)[0])) !== 'application/json') {
            return false;
        }
        $base = $site->getBase();
        $origin = $base->getScheme() . '://' . $base->getAuthority();
        return $request->getHeaderLine('Origin') === $origin;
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
