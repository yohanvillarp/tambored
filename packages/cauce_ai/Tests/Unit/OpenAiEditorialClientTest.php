<?php

declare(strict_types=1);

namespace Cauce\Ai\Tests\Unit;

use Cauce\Ai\Client\HttpPoster;
use Cauce\Ai\Editorial\OpenAiEditorialClient;
use PHPUnit\Framework\TestCase;

final class OpenAiEditorialClientTest extends TestCase
{
    public function testRequestsStructuredOutputAndKeepsTheEditorialInputSeparate(): void
    {
        $transport = $this->createMock(HttpPoster::class);
        $transport->expects(self::once())->method('post')->with(
            'https://api.openai.com/v1/responses',
            self::callback(static fn (array $headers): bool => $headers['Authorization'] === 'Bearer fixture'),
            self::callback(static function (string $payload): bool {
                $request = json_decode($payload, true);
                return $request['model'] === 'fixture-model' && $request['store'] === false
                    && $request['input'] === 'Notas de prueba'
                    && !str_contains($request['instructions'], 'Notas de prueba')
                    && $request['text']['format']['strict'] === true
                    && $request['max_output_tokens'] === 900;
            }),
            30,
        )->willReturn(['status' => 200, 'body' => json_encode([
            'status' => 'completed',
            'output' => [
                ['type' => 'reasoning'],
                ['type' => 'message', 'role' => 'assistant', 'content' => [
                    ['type' => 'output_text', 'text' => '{"proposal":"Propuesta local","observations":["Verifica la fecha"]}'],
                ]],
            ],
            'usage' => ['input_tokens' => 18, 'output_tokens' => 10],
        ])]);
        $result = (new OpenAiEditorialClient($transport))->generate('fixture', 'fixture-model', 'rewrite', 'tt_content', 'Notas de prueba');
        self::assertSame('Propuesta local', $result['proposal']);
        self::assertSame(['Verifica la fecha'], $result['observations']);
        self::assertSame(10, $result['outputTokens']);
    }

    public function testRejectsAnIncompleteResponse(): void
    {
        $transport = $this->createStub(HttpPoster::class);
        $transport->method('post')->willReturn(['status' => 200, 'body' => '{"status":"incomplete","output":[]}']);
        $this->expectExceptionMessage('provider_incomplete');
        (new OpenAiEditorialClient($transport))->generate('fixture', 'fixture-model', 'title', 'tt_content', 'Notas');
    }

    public function testRejectsARefusal(): void
    {
        $transport = $this->createStub(HttpPoster::class);
        $transport->method('post')->willReturn(['status' => 200, 'body' => json_encode([
            'status' => 'completed',
            'output' => [['type' => 'message', 'role' => 'assistant', 'content' => [['type' => 'refusal']]]],
        ])]);
        $this->expectExceptionMessage('proposal_refused');
        (new OpenAiEditorialClient($transport))->generate('fixture', 'fixture-model', 'title', 'tt_content', 'Notas');
    }
}
