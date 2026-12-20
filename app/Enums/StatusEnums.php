<?php

namespace App\Enums;

/** Database status values shared with upstream's nullable string columns. */
final class StatusEnums
{
    public const ACTIVE = null;

    public const DISABLED = 'disabled';

    public const DELETED = 'deleted';

    public const DELETE_QUEUE = 'delete';

    public const SUSPENDED = 'suspended';

    public const BANNED = 'banned';

    public static function isActive(?string $status): bool
    {
        return $status === self::ACTIVE;
    }
}
