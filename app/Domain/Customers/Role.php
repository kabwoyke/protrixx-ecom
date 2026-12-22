<?php

namespace App\Domain\Customers;

enum Role: string
{
    case Owner = 'owner';
    case Staff = 'staff';
}
