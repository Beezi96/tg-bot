<?php
declare(strict_types=1);

namespace App\Application;

use App\Domain\Challenge;

interface ChallengeGenerator
{
    public function generate(int $userId): Challenge;
}