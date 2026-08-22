<?php
declare(strict_types=1);

namespace App\Domain;

final class User
{
    public function __construct(
        private readonly int $telegramId,
        private readonly ?string $displayName = null,
        private bool $hasAccess = false,
    )
    {
    }

    public function telegramId(): int
    {
        return $this->telegramId;
    }

    public function displayName(): ?string
    {
        return $this->displayName;
    }

    public function hasAccess(): bool
    {
        return $this->hasAccess;
    }

    public function grantAccess(): void
    {
        $this->hasAccess = true;
    }

}