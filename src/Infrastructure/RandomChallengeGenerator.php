<?php
declare(strict_types=1);

namespace App\Infrastructure;

use App\Application\ChallengeGenerator;
use App\Domain\Challenge;
use Closure;

final class RandomChallengeGenerator implements ChallengeGenerator
{
    private readonly Closure $randomNumber;
    public function __construct(?Closure $randomNumber = null)
    {
        $this->randomNumber = $randomNumber ?? static fn (int $min, int $max): int => random_int($min, $max);

    }
    public function generator(int $userId): Challenge
    {
        $left = ($this->randomNumber)(1, 100);
        $right = ($this->randomNumber)(1, 100);

        return new Challenge(null, $userId, $left, $right);

    }
}