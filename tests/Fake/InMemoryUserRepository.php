<?php
declare(strict_types=1);

namespace Test\Fake;

use App\Domain\User;
use App\Domain\UserRepository;

final class InMemoryUserRepository implements UserRepository
{
    private array $users = [];

    public function getOrCreate(int $telegramId, ?string $displayName): User
    {
        return $this->users[$telegramId] ??= new User($telegramId, $displayName);
    }

    public function save(User $user): void
    {
        $this->users[$user->telegramId()] = $user;
    }
}