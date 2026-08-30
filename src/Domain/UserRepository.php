<?php
declare(strict_types=1);

namespace App\Domain;

interface UserRepository
{
    public function getOrCreate(int $telegramId, ?string $displayName): User;

    public function save(User $user): void;

}