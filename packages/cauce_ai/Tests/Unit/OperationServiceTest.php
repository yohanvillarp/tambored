<?php

declare(strict_types=1);

namespace Cauce\Ai\Tests\Unit;

use Cauce\Ai\Client\HttpPoster;
use Cauce\Ai\Client\LiveChatClient;
use Cauce\Ai\Client\SimulatedModelClient;
use Cauce\Ai\Log\OperationLog;
use Cauce\Ai\Runtime\AiMode;
use Cauce\Ai\Runtime\OperationService;
use Cauce\Ai\Runtime\SchemaValidatorAdapter;
use Cauce\Ai\Schema\SchemaCatalog;
use Cauce\Ai\Schema\SchemaValidator;
use Cauce\Ai\Tool\Tool;
use Cauce\Ai\Tool\ToolRegistry;
use PHPUnit\Framework\TestCase;

final class OperationServiceTest extends TestCase
{
    public function testSimulatedClassificationIsMarkedAndValid(): void
    {
        $log = new MemoryOperationLog();
        $result = $this->service($log)->run('image.classify', ['scope' => 'participacion', 'imageSha256' => 'abc']);
        self::assertFalse($result->fallback);
        self::assertSame('simulated', $result->mode);
        self::assertFalse($result->accountVerified);
        self::assertContains(
            'SIMULATED: respuesta generada localmente, sin llamada a Meta Model API.',
            $result->proposal['visual_evidence_notes'] ?? [],
        );
    }

    public function testDailyLimitFallsBackWithoutAProposal(): void
    {
        putenv('CAUCE_AI_DAILY_LIMIT=1');
        try {
            $log = new MemoryOperationLog();
            $log->append([
                'operation' => 'image.classify',
                'status' => 'validated',
                'response_json' => '',
                'input_hash' => 'other',
            ]);
            $result = $this->service($log)->run('image.classify', ['scope' => 'ambiente', 'imageSha256' => 'xyz']);
            self::assertTrue($result->fallback);
            self::assertNull($result->proposal);
            self::assertSame('daily_limit', $result->reason);
        } finally {
            putenv('CAUCE_AI_DAILY_LIMIT');
        }
    }

    public function testUnknownToolDoesNotRun(): void
    {
        $log = new MemoryOperationLog();
        $result = $this->service($log, new ToolRegistry())->run('tools.call', ['purpose' => 'test']);
        self::assertTrue($result->fallback);
        self::assertStringContainsString('no registrada', $result->reason);
    }

    public function testSchemaRejectsExtraFields(): void
    {
        $validator = new SchemaValidator();
        $schema = (new SchemaCatalog())->get(SchemaCatalog::CLASSIFY);
        $payload = (new SimulatedModelClient())->complete('image.classify', ['scope' => 'participacion']);
        $payload['invented'] = true;
        $this->expectException(\Cauce\Ai\Schema\SchemaException::class);
        $validator->validate($schema, $payload);
    }

    public function testLiveClientRetriesOnceOn503(): void
    {
        $calls = 0;
        $poster = new class($calls) implements HttpPoster {
            public function __construct(private int &$calls) {}
            public function post(string $url, array $headers, string $body, int $timeoutSeconds): array
            {
                $this->calls++;
                if ($this->calls === 1) {
                    return ['status' => 503, 'body' => ''];
                }
                return ['status' => 200, 'body' => '{"ok":true}'];
            }
        };
        $decoded = (new LiveChatClient($poster, 'test-key'))->post(['model' => 'muse-spark-1.3']);
        self::assertSame(['ok' => true], $decoded);
        self::assertSame(2, $calls);
    }

    private function service(OperationLog $log, ?ToolRegistry $tools = null): OperationService
    {
        return new OperationService(
            new AiMode(),
            new SimulatedModelClient(),
            new SchemaCatalog(),
            new SchemaValidatorAdapter(new SchemaValidator()),
            $tools ?? new ToolRegistry([new class implements Tool {
                public function name(): string
                {
                    return 'list_categories';
                }
                public function execute(array $arguments): array
                {
                    return ['bache'];
                }
            }]),
            $log,
        );
    }
}

final class MemoryOperationLog implements OperationLog
{
    /** @var list<array<string, mixed>> */
    public array $rows = [];

    public function findValidated(string $operation, string $hash): ?array
    {
        foreach ($this->rows as $row) {
            if ($row['operation'] === $operation && $row['input_hash'] === $hash && $row['status'] === 'validated') {
                return $row;
            }
        }
        return null;
    }

    public function countToday(): int
    {
        return count($this->rows);
    }

    public function append(array $record): int
    {
        $record['uid'] = count($this->rows) + 1;
        $this->rows[] = $record;
        return (int)$record['uid'];
    }
}
