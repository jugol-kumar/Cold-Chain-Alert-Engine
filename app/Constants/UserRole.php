<?php
namespace App\Constants;

class UserRole
{
    public const string OWNER = 'owner';
    public const string STAFF = 'staff';

    public const array ALL = [ self::OWNER, self::STAFF, ];

    public static function getRoles(): array
    {
        return self::ALL;
    }
}
