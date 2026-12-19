<?php

namespace App\Enum;

enum UserRole: string
{
    case Teacher = 'TEACHER';
    case Student = 'STUDENT';
}
