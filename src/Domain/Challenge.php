<?php
declare(strict_types=1);

namespace App\Domain;

final class Challenge
{
    public function __construct(
        private readonly ?int $id,
        private readonly int $userId,
        private readonly int $left,
        private readonly int $right,
        private int $attempts = 0,
        private bool $solved = false,
    )
    {
    }

    public function question(): string
    {
        return sprintf('%d + %d = ?', $this->left, $this->right);
    }

    public function userId(): int
    {
        return $this->userId;
    }

    public function expectedAnswer(): int
    {
        return $this->left + $this->right;
    }

    public function isCorrect(int $answer): bool
    {
        return $answer === $this->expectedAnswer();
    }

    public function registerFailedAttempt(): void
    {
        ++$this->attempts;
    }

    public function attempts(): int
    {
        return $this->attempts;
    }

    public function markSolved(): void
    {
        $this->solved = true;
    }

    public function isSolved(): bool
    {
        return $this->solved;
    }
}