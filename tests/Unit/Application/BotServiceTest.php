<?php
declare(strict_types=1);

namespace Test\Unit\Application;

use App\Application\BotService;
use App\Application\ChallengeGenerator;
use App\Application\SecretProvider;
use App\Domain\Challenge;
use App\Domain\User;
use PHPUnit\Framework\TestCase;
use Test\Fake\InMemoryAccessTransaction;
use Test\Fake\InMemoryChallengeRepository;
use Test\Fake\InMemoryUserRepository;

final class BotServiceTest extends TestCase
{
    // Тест. Начало регистрации пользователя и предоставление задачи
    public function testStartRegistersUserAndOffersChallenge()
    {
        $users = new InMemoryUserRepository();
        $service = $this->createService($users);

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
        $service = $this->createService($users);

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
        $service = $this->createService($users, $challenges, $generator);
        $reply = $service->challenge(1001, 'Alex');

        self::assertSame('11 + 22 = ?', $reply->text());
        self::assertSame(
            '11 + 22 = ?',
            $challenges->findActiveForUser(1001)?->question(),
        );
    }

    // Тестовое задание возвращает существующее задание, не создавая новое.
    public function testChallengeReturnsExistingChallengeWithoutGeneratingAnotherOne(): void
    {
        $users = new InMemoryUserRepository();
        $challenges = new InMemoryChallengeRepository();
        $generationCount = 0;
        $generator = new class ($generationCount) implements ChallengeGenerator {
            public function __construct(private int &$generationCount)
            {
            }

            public function generate(int $userId): Challenge
            {
                ++$this->generationCount;
                return new Challenge(null, $userId, 11, 22);
            }
        };

        $service = $this->createService($users, $challenges, $generator);

        $firstReply = $service->challenge(1001, 'Alex');
        $secondReply = $service->challenge(1001, 'Alex');

        self::assertSame('11 + 22 = ?', $firstReply->text());
        self::assertSame('11 + 22 = ?', $secondReply->text());
        self::assertSame(1, $generationCount);
    }

    // Тестовый ответ предлагает задание-вызов, когда у пользователя нет активного задания-вызова.
    public function testAnswerOffersChallengeWhenUserHasNoActiveChallenge(): void
    {
        $users = new InMemoryUserRepository();
        $challenges = new InMemoryChallengeRepository();
        $generator = new class implements ChallengeGenerator {
            public function generate(int $userId): Challenge
            {
                return new Challenge(null, $userId, 11, 22);
            }
        };
        $service = $this->createService($users, $challenges, $generator);

        $reply = $service->answer(1001, 'Alex', 33);

        self::assertStringContainsString('/challenge', $reply->text());
    }

    // Неправильный ответ в тесте регистрирует попытку и сохраняет активность проверки
    public function testWrongAnswerRegistersAttemptAndKeepsChallengeActive(): void
    {
        $users = new InMemoryUserRepository();
        $challenges = new InMemoryChallengeRepository();
        $challenge = new Challenge(null, 1001, 11, 22);
        $challenges->save($challenge);
        $generator = new class implements ChallengeGenerator {
            public function generate(int $userId): Challenge
            {
                return new Challenge(null, $userId, 1, 1);
            }
        };
        $service = $this->createService($users, $challenges, $generator);

        $reply = $service->answer(1001, 'Alex', 32);

        self::assertStringContainsString('Неверно', $reply->text());
        self::assertSame(1, $challenge->attempts());
        self::assertSame($challenge, $challenges->findActiveForUser(1001),
        );
    }

    // Правильный ответ на тест решает задачу и предоставляет доступ.
    public function testCorrectAnswerSolvesChallengeAndGrantsAccess(): void
    {
        $users = new InMemoryUserRepository();
        $user = $users->getOrCreate(1001, 'Alex');
        $challenges = new InMemoryChallengeRepository();
        $challenge = new Challenge(null, 1001, 11, 22);
        $challenges->save($challenge);
        $generator = new class implements ChallengeGenerator {
            public function generate(int $userId): Challenge
            {
                return new Challenge(null, $userId, 1, 1);
            }
        };
        $service = $this->createService($users, $challenges, $generator);

        $reply = $service->answer(1001, 'Alex', 33);

        self::assertStringContainsString('/secret', $reply->text());
        self::assertTrue($challenge->isSolved());
        self::assertTrue($user->hasAccess());

    }

    // Проверка секрета запрещена без доступа.
    public function testSecretIsDeniedWithoutAccess(): void
    {
        $users = new InMemoryUserRepository();
        $service = $this->createService($users);

        $reply = $service->secret(1001, 'Alex');

        self::assertStringContainsString('/challenge', $reply->text());
    }

    // Секретный ключ возвращается пользователю с доступом.
    public function testSecretIsReturnedToUserWithAccess(): void
    {
        $users = new InMemoryUserRepository();
        $user = new User(1001, 'Alex', true);
        $users->save($user);
        $secretProvider =  new class implements SecretProvider {
            public function get(): string
            {
                return 'Секретное досье';
            }
        };

        $service = $this->createService($users, secretProvider: $secretProvider);;

        $reply = $service->secret(1001, 'Alex');

        self::assertSame('Секретное досье', $reply->text());
    }

    // Список доступных команд в справке.
    public function testHelpListsAvailableCommands(): void
    {
        $users = new InMemoryUserRepository();
        $service = $this->createService($users);

        $reply = $service->help();

        self::assertStringContainsString('/start', $reply->text());
        self::assertStringContainsString('/challenge', $reply->text());
        self::assertStringContainsString('/secret', $reply->text());
        self::assertStringContainsString('/help', $reply->text());
    }

    private function createService(
        InMemoryUserRepository $users,
        ?InMemoryChallengeRepository $challenges = null,
        ?ChallengeGenerator $generator = null,
        ?SecretProvider $secretProvider = null,
    ): BotService
    {
        $challenges ??= new InMemoryChallengeRepository();
        $generator ??= new class implements ChallengeGenerator {
            public function generate(int $userId): Challenge
            {
                return new Challenge(null, $userId, 11, 22);
            }
        };

        $secretProvider ??= new class implements SecretProvider {
            public function get(): string
            {
                return 'Секретное досье';
            }
        };

        return new BotService(
            $users,
            $challenges,
            $generator,
            new InMemoryAccessTransaction($users, $challenges),
            $secretProvider
        );
    }
}