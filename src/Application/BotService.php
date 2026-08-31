<?php
declare(strict_types=1);

namespace App\Application;

use App\Domain\Challenge;
use App\Domain\ChallengeRepository;
use App\Domain\UserRepository;

final readonly class BotService
{
    public function __construct(
        private UserRepository $users,
        private ChallengeRepository $challenges,
        private ChallengeGenerator $generator,
        private AccessTransaction $accessTransaction,
        private SecretProvider $secretProvider,
    )
    {
    }

    public function start(int $telegramId, ?string $displayName): BotReply
    {
        $user = $this->users->getOrCreate($telegramId, $displayName);

        if ($user->hasAccess()) {
            return new BotReply('С возвращением! Доступ уже открыт. Используйте /secret.');
        }

        return new BotReply(
            'Добро пожаловать! Решите пример, чтобы открыть секрет. Используйте /challenge.',
        );
    }

    public function challenge(int $telegramId, ?string $displayName): BotReply
    {
        $user = $this->users->getOrCreate($telegramId, $displayName);

        if ($user->hasAccess()) {
            return new BotReply('Проверка уже пройдена. Используйте /secret.');
        }

        $challenge = $this->challenges->findActiveForUser($telegramId);

        if ($challenge === null) {
            $challenge = $this->generator->generate($telegramId);
            $this->challenges->save($challenge);
        }

        return new BotReply($challenge->question());
    }

    public function answer(int $telegramId, ?string $displayName, int $answer): BotReply
    {
        $user = $this->users->getOrCreate($telegramId, $displayName);

        $challenge = $this->challenges->findActiveForUser($telegramId);

        if ($challenge === null) {
            return new BotReply('Активного задания нет. Используйте /challenge.');
        }

        if (!$challenge->isCorrect($answer)) {
            $challenge->registerFailedAttempt();
            $this->challenges->save($challenge);

            return new BotReply('Неверно. Попробуйте решить тот же пример ещё раз.');
        }

        $this->accessTransaction->grant($user, $challenge);

        return new BotReply('Верно! Доступ открыт. Используйте /secret.');
    }

    public function secret(int $telegramId, ?string $displayName): BotReply
    {
        $user = $this->users->getOrCreate($telegramId, $displayName);

        if (!$user->hasAccess()) {
            return new BotReply('Доступ закрыт. Сначала используйте /challenge.');
        }

        return new BotReply($this->secretProvider->get());

    }

    public function help(): BotReply
    {
        return new BotReply(<<<TEXT
        Доступные команды:
        /start — начать работу с ботом
        /challenge — получить арифметический пример
        /secret — получить секрет после правильного ответа
        /help — показать эту справку
        TEXT);
    }
}