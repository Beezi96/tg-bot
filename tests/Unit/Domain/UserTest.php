<?php

namespace Test\Unit\Domain;

use App\Domain\User;
use PHPUnit\Framework\TestCase;

final class UserTest extends TestCase
{
    // Тест раскрывает личность пользователя Telegram.
    public function testExposesTelegramIdentity(): void
    {
        $user = new User(1001, 'Alex');

        self::assertSame(1001, $user->telegramId());
        self::assertSame('Alex', $user->displayName());
    }

    // Отображаемое имя (необязательно)
    public function testDisplayNameIsOptional(): void
    {
        $user = new User(1001,);

        self::assertNull($user->displayName());
    }

    // Доступ к тестированию может быть предоставлен.
    public function testAccessCanBeGranted(): void
    {
        $user = new User(1001, 'Alex');

        self::assertFalse($user->hasAccess());
        $user->grantAccess();
        self::assertTrue($user->hasAccess());
    }
}