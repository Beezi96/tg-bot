<?php
declare(strict_types=1);

namespace Test\Fake;

use App\Application\AccessTransaction;
use App\Domain\Challenge;
use App\Domain\ChallengeRepository;
use App\Domain\User;
use App\Domain\UserRepository;

final readonly class InMemoryAccessTransaction implements AccessTransaction
{
    public function __construct(
        private UserRepository $users,
        private ChallengeRepository $challenges,
    ) {}

    public function grant(User $user, Challenge $challenge): void
    {
        $challenge->markSolved();
        $user->grantAccess();

        $this->challenges->save($challenge);
        $this->users->save($user);
    }
}