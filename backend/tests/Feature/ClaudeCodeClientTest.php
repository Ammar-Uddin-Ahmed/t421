<?php

namespace Tests\Feature;

use App\Services\Ai\AiRequest;
use App\Services\Ai\AiUnavailableException;
use App\Services\Ai\ClaudeCodeClient;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

/** The local-only `claude` command driver, against Process::fake (nothing is run). */
class ClaudeCodeClientTest extends TestCase
{
    private function fakeOutput(array $output, int $exitCode = 0): void
    {
        Process::fake(['*' => Process::result(output: json_encode($output), exitCode: $exitCode)]);
    }

    public function test_it_answers_without_tools_and_keeps_earlier_turns_as_json(): void
    {
        $this->fakeOutput(['is_error' => false, 'stop_reason' => 'end_turn', 'result' => ' TEST answer ', 'usage' => ['input_tokens' => 9, 'output_tokens' => 3]]);

        $reply = (new ClaudeCodeClient)->send(new AiRequest(AiRequest::PURPOSE_TUTOR, 'SYSTEM', [
            ['role' => 'user', 'content' => 'first'],
            ['role' => 'assistant', 'content' => 'second'],
            ['role' => 'user', 'content' => 'TEST question'],
        ]));

        $this->assertSame('TEST answer', $reply->text);
        $this->assertSame(9, $reply->inputTokens);
        Process::assertRan(function (PendingProcess $process): bool {
            $tools = array_search('--tools', $process->command, true);

            return $tools !== false && $process->command[$tools + 1] === ''
                && in_array('--strict-mcp-config', $process->command, true)
                && in_array('--safe-mode', $process->command, true)
                && $process->environment['ANTHROPIC_API_KEY'] === false
                && str_contains($process->input, '{"role":"assistant","content":"second"}')
                && str_ends_with($process->input, 'TEST question');
        });
    }

    public function test_structured_output_comes_back_as_json(): void
    {
        $this->fakeOutput(['is_error' => false, 'stop_reason' => 'end_turn', 'result' => '', 'structured_output' => ['category' => 'ok']]);

        $reply = (new ClaudeCodeClient)->send(new AiRequest(AiRequest::PURPOSE_MODERATION, 'SYSTEM', [['role' => 'user', 'content' => 'x']], ['type' => 'object']));

        $this->assertSame(['category' => 'ok'], $reply->json());
    }

    public function test_an_error_result_fails_closed(): void
    {
        $this->fakeOutput(['is_error' => true, 'result' => 'Please run claude login'], 1);

        $this->expectException(AiUnavailableException::class);
        (new ClaudeCodeClient)->send(new AiRequest(AiRequest::PURPOSE_TUTOR, 'SYSTEM', [['role' => 'user', 'content' => 'x']]));
    }
}
