<?php
declare(strict_types=1);

namespace App\Application;

use App\Domain\Challenge;
use App\Domain\ChallengeRepository;
use App\Domain\UserRepository;

final readonly class BotService
{
    public function __construct(
        private UserRepository $user,
        private ?ChallengeRepository $challenges = null,
        private ?ChallengeGenerator $generator = null,
    )
    {
    }

    public function start(int $telegramId, ?string $displayName): BotReply
    {
        $user = $this->user->getOrCreate($telegramId, $displayName);

        if ($user->hasAccess()) {
            return new BotReply('С возвращением! Доступ уже открыт. Используйте /secret.');
        }

        return new BotReply(
            'Добро пожаловать! Решите пример, чтобы открыть секрет. Используйте /challenge.',
        );
    }

    public function challenge(int $telegramId, ?string $displayName): BotReply
    {
        $user = $this->user->getOrCreate($telegramId, $displayName);

        if ($user->hasAccess()) {
            return new BotReply('Проверка уже пройдена. Используйте /secret.');
        }

        if ($this->challenges === null || $this->generator === null) {
            throw new \LogicException('Challenge dependencies are not configured.');
        }

        $challenge = $this->challenges->findActiveForUser($telegramId);

        if ($challenge === null) {
            $challenge = $this->generator->generate($telegramId);
            $this->challenges->save($challenge);
        }

        return new BotReply($challenge->question());
    }
}