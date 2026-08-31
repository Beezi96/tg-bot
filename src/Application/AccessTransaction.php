<?php
declare(strict_types=1);

namespace App\Application;

use App\Domain\Challenge;
use App\Domain\User;

interface AccessTransaction
{
    public function grant(User $user, Challenge $challenge): void;
}