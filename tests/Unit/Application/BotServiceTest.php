<?php
declare(strict_types=1);

namespace Test\Unit\Application;

use App\Application\BotService;
use App\Application\ChallengeGenerator;
use App\Domain\Challenge;
use App\Domain\User;
use PHPUnit\Framework\TestCase;
use Test\Fake\InMemoryChallengeRepository;
use Test\Fake\InMemoryUserRepository;

final class BotServiceTest extends TestCase
{
    // Тест. Начало регистрации пользователя и предоставление задачи
    public function testStartRegistersUserAndOffersChallenge()
    {
        $users = new InMemoryUserRepository();
        $service = new BotService($users);

        $reply = $service->start(1001, 'Alex');

        self::assertStringContainsString('/challenge', $reply->text());
        self::assertSame(1001, $users->getOrCreate(1001, null)->telegramId());

    }

    // Тест предоставляет секретный ключ пользователю, уже имеющему доступ.
    public function testStartOffersSecretToUserWhoAlreadyHasAccess(): void
    {
        $users = new InMemoryUserRepository();
        $user = new User(1001, 'Alex', true);
        $users->save($user);
        $service = new BotService($users);

        $reply = $service->start(1001, 'Alex');
        self::assertStringContainsString('/secret', $reply->text());
    }

    // test Challenge создает и возвращает новый вызов.
    public function testChallengeCreatesAndReturnsNewChallenge(): void
    {
        $users = new InMemoryUserRepository();
        $challenges = new InMemoryChallengeRepository();
        $generator = new class implements ChallengeGenerator {
            public function generate(int $userId): Challenge
            {
                return new Challenge(null, $userId, 11, 22);
            }
        };
        $service = new BotService($users, $challenges, $generator);
        $reply = $service->challenge(1001, 'Alex');

        self::assertSame('11 + 22 = ?', $reply->text());
        self::assertSame(
            '11 + 22 = ?',
            $challenges->findActiveForUser(1001)?->question(),
        );
    }
}