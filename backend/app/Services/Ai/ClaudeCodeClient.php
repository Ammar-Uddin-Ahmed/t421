<?php

namespace App\Services\Ai;

use Illuminate\Process\Exceptions\ProcessTimedOutException;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Throwable;

/**
 * Local development only (AiServiceProvider): answers through the `claude` command and the login of this computer's
 * user, so the tutor can be tried without an API key. Same idea as the AI leads research in Dyafa-CRM. A personal or
 * team Claude login must not serve learners, so every other environment uses AnthropicClient with an API key.
 *
 * The prompt holds learner text, so the command gets no tools, no MCP servers and no user or project customisations.
 */
class ClaudeCodeClient implements AiClient
{
    public function send(AiRequest $request): AiReply
    {
        $config = (array) config('lisan.ai');
        $purpose = (array) ($config['purposes'][$request->purpose] ?? []);
        $model = $request->purpose === AiRequest::PURPOSE_MODERATION ? $config['moderation_model'] : $config['model'];

        // A file, because a multi-line argument does not survive the Windows command line.
        $systemFile = tempnam(sys_get_temp_dir(), 'lisan-ai-');
        if ($systemFile === false) {
            throw new AiUnavailableException('cli_failed');
        }

        try {
            File::put($systemFile, $request->system);

            $command = [
                (string) ($config['cli_command'] ?? 'claude'),
                '--print',
                '--output-format', 'json',
                '--system-prompt-file', $systemFile,
                '--model', (string) $model,
                '--tools', '',
                '--strict-mcp-config',
                '--safe-mode',
                '--no-session-persistence',
            ];
            if (filled($purpose['effort'] ?? null)) {
                array_push($command, '--effort', (string) $purpose['effort']);
            }
            if ($request->schema) {
                array_push($command, '--json-schema', json_encode($request->schema, JSON_THROW_ON_ERROR));
            }

            $result = Process::path(sys_get_temp_dir())
                // The whole environment: inside a web request Symfony Process drops USERPROFILE and the like, and `claude`
                // then cannot find the login. No API key, so it is always the browser login.
                ->env([...getenv(), 'ANTHROPIC_API_KEY' => false])
                ->timeout((int) ($purpose['timeout_seconds'] ?? $config['timeout_seconds'] ?? 60))
                ->input($this->prompt($request->messages))
                ->run($command);
        } catch (ProcessTimedOutException) {
            throw new AiUnavailableException('timeout');
        } catch (Throwable) {
            throw new AiUnavailableException('cli_failed');
        } finally {
            File::delete($systemFile);
        }

        $output = json_decode($result->output(), true);
        if (! is_array($output)) {
            throw new AiUnavailableException('cli_failed');
        }

        $stopReason = (string) ($output['stop_reason'] ?? 'unknown');
        if (($result->failed() || ($output['is_error'] ?? false)) && ! in_array($stopReason, ['refusal', 'max_tokens'], true)) {
            throw new AiUnavailableException('cli_error');
        }

        $structured = $output['structured_output'] ?? null;

        return new AiReply(
            text: $request->schema && is_array($structured)
                ? json_encode($structured, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)
                : trim((string) ($output['result'] ?? '')),
            stopReason: $stopReason,
            model: (string) $model,
            inputTokens: $output['usage']['input_tokens'] ?? null,
            outputTokens: $output['usage']['output_tokens'] ?? null,
        );
    }

    /**
     * The command takes one prompt. Earlier turns go in as JSON, so learner text cannot pose as another turn.
     *
     * @param  list<array{role: string, content: string}>  $messages
     */
    private function prompt(array $messages): string
    {
        $last = array_pop($messages);
        $content = (string) ($last['content'] ?? '');
        if ($messages === []) {
            return $content;
        }

        return "Earlier turns of this conversation, as JSON (context only):\n"
            .json_encode($messages, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)
            ."\n\nReply to this new message:\n".$content;
    }
}
