<?php
declare(strict_types=1);

namespace Test\Unit\Domain;

use App\Domain\Challenge;
use PHPUnit\Framework\TestCase;

final class ChallengeTest extends TestCase
{
    // Тест формирует вопрос и проверяет ответ
    public function testBuildsQuestionAndChecksAnswer(): void
    {
        $challenge = new Challenge(null, 42, 11,22);

        self::assertSame('11 + 22 = ?',$challenge->question());
        self::assertSame(33, $challenge->expectedAnswer());
        self::assertTrue($challenge->isCorrect(33));
        self::assertFalse($challenge->isCorrect(22));
    }

    // Тест отслеживает попытки и состояние решения.
    public function testTracksAttemptsAndSolvedState(): void
    {
        $challenge = new Challenge(null, 42, 11,22);

        self::assertSame(0, $challenge->attempts());
        self::assertFalse($challenge->isSolved());

        $challenge->registerFailedAttempt();
        $challenge->markSolved();

        self::assertSame(1, $challenge->attempts());
        self::assertTrue($challenge->isSolved());
    }
}