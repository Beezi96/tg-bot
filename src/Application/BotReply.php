<?php
declare(strict_types=1);

namespace App\Application;

final readonly class BotReply
{
    public function __construct(private string $text)
    {
    }

    public function text(): string
    {
        return $this->text;
    }
}