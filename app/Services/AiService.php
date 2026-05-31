<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class AiService
{
    public function chat(array $messages, string $model = 'claude-sonnet-4-5'): string
    {
        if ($this->isAnthropicModel($model)) {
            return $this->callAnthropic($messages, $model);
        }

        if ($this->isLocalModel($model)) {
            return $this->callOllama($messages, $model);
        }

        return $this->callGroq($messages, $model);
    }

    private function isAnthropicModel(string $model): bool
    {
        return str_starts_with($model, 'claude');
    }

    private function isLocalModel(string $model): bool
    {
        $localModels = ['llama3.2', 'llama3.2:1b', 'llama3', 'mistral', 'gemma', 'phi3'];
        return in_array($model, $localModels);
    }

    private function callAnthropic(array $messages, string $model): string
    {
        // Anthropic uses a separate 'system' parameter, not inside messages array
        // Extract system message if present
        $system   = '';
        $filtered = [];

        foreach ($messages as $msg) {
            if ($msg['role'] === 'system') {
                $system = $msg['content'];
            } else {
                $filtered[] = $msg;
            }
        }

        $payload = [
            'model'      => $model,
            'max_tokens' => 1024,
            'messages'   => $filtered,
        ];

        if (!empty($system)) {
            $payload['system'] = $system;
        }

        $response = Http::withHeaders([
            'x-api-key'         => env('ANTHROPIC_API_KEY'),
            'anthropic-version' => '2023-06-01',
            'content-type'      => 'application/json',
        ])->post('https://api.anthropic.com/v1/messages', $payload);

        if ($response->failed()) {
            throw new \Exception('Anthropic error: ' . $response->body());
        }

        return $response->json('content.0.text');
    }

    private function callOllama(array $messages, string $model): string
    {
        $response = Http::timeout(120)->post('http://127.0.0.1:11434/api/chat', [
            'model'    => $model,
            'messages' => $messages,
            'stream'   => false,
        ]);

        if ($response->failed()) {
            throw new \Exception('Ollama failed: ' . $response->body());
        }

        return $response->json('message.content');
    }

    private function callGroq(array $messages, string $model): string
    {
        $response = Http::withToken(env('GROQ_API_KEY'))
            ->post('https://api.groq.com/openai/v1/chat/completions', [
                'model'    => $model,
                'messages' => $messages,
            ]);

        if ($response->failed()) {
            throw new \Exception('Groq error: ' . $response->body());
        }

        return $response->json('choices.0.message.content');
    }
}