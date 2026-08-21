<?php

namespace App\Enums;

enum UserRole: string
{
    case Client = 'client';
    case Secretary = 'secretary';
    case Admin = 'admin';
}
