<?php
declare(strict_types=1);

namespace App\Application;

interface SecretProvider
{
    public function get(): string;
}