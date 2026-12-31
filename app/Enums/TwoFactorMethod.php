<?php

namespace App\Enums;

enum TwoFactorMethod: string
{
    case Email = 'email';
    case App = 'app';
    case Telegram = 'telegram';
}
