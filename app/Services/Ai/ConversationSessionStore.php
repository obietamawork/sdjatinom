<?php

namespace App\Services\Ai;

use Illuminate\Session\Store;
use Illuminate\Support\Str;

class ConversationSessionStore
{
    public function __construct(private readonly AiSensitiveDataRedactor $redactor) {}

    public function state(Store $session, string $channel, string $default): string
    {
        return (string) $session->get($this->key($channel).'.state', $default);
    }

    public function record(Store $session, string $channel, string $state, string $userText, string $answer): void
    {
        $key = $this->key($channel);
        $turns = $session->get($key.'.turns', []);
        $turns[] = [
            'user' => Str::limit($this->redactor->redact($userText), 500, ''),
            'assistant' => Str::limit($answer, 1200, ''),
        ];
        $maxTurns = (int) config('ai.chatbot_foundations.max_session_turns', 8);

        $session->put($key, [
            'state' => $state,
            'turns' => array_slice($turns, -$maxTurns),
            'updated_at' => now()->toIso8601String(),
        ]);
    }

    public function reset(Store $session, string $channel, string $state): void
    {
        $session->put($this->key($channel), [
            'state' => $state,
            'turns' => [],
            'updated_at' => now()->toIso8601String(),
        ]);
    }

    private function key(string $channel): string
    {
        return 'chatbot_foundations.'.$channel;
    }
}
