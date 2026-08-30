<?php
declare(strict_types=1);

namespace Test\Unit\Infrastructure;

use App\Infrastructure\RandomChallengeGenerator;
use PHPUnit\Framework\TestCase;

final class RandomChallengeGeneratorTest extends TestCase
{
    // Тест создает задачу, используя случайные числа в ожидаемом диапазоне.
    public function testCreatesChallengeFromRandomNumbersInExpectedRange(): void
    {
        $numbers = [11, 22];
        $requestedRanges = [];

        $randomNumber = static function (int $min, int $max) use (&$numbers, &$requestedRanges): int {
            $requestedRanges[] = [$min, $max];

            return array_shift($numbers);
        };

        $generator = new RandomChallengeGenerator($randomNumber);

        $challenge = $generator->generate(1001);

        self::assertSame('11 + 22 = ?', $challenge->question());
        self::assertSame(33, $challenge->expectedAnswer());
        self::assertSame(1001, $challenge->userId());
        self::assertSame([[1, 100], [1, 100]], $requestedRanges);

    }
}