<?php

namespace App\Data\Ai;

readonly class AiSource
{
    public function __construct(
        public string $title,
        public string $type,
        public string $url,
        public string $excerpt,
        public int $score = 0,
    ) {}

    /**
     * @return array{title: string, type: string, url: string, excerpt: string}
     */
    public function toArray(): array
    {
        return [
            'title' => $this->title,
            'type' => $this->type,
            'url' => $this->url,
            'excerpt' => $this->excerpt,
        ];
    }
}
