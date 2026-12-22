<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Analyst = 'analyst';

    public function isAdmin(): bool
    {
        return $this === self::Admin;
    }
}
