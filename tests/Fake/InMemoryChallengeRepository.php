<?php
declare(strict_types=1);

namespace Test\Fake;

use App\Domain\Challenge;
use App\Domain\ChallengeRepository;

final class InMemoryChallengeRepository implements ChallengeRepository
{
    private array $activeChallenges = [];

    public function findActiveForUser(int $telegramId): ?Challenge
    {
        return $this->activeChallenges[$telegramId] ?? null;
    }

    public function save(Challenge $challenge): void
    {
        $this->activeChallenges[$challenge->userId()] = $challenge;
    }
}