<?php

namespace App\Domain;

interface ChallengeRepository
{
    public function findActiveForUser(int $telegramId): ?Challenge;

    public function save(Challenge $challenge): void;

}