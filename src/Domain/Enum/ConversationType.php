<?php

declare(strict_types=1);

namespace App\Domain\Enum;

/**
 * @package App\Domain\Enum
 * @author  Rami Aouinti <rami.aouinti@gmail.com>
 */
enum ConversationType: string
{
    case DIRECT = 'direct';      // 1-to-1 conversation between two users
    case GROUP = 'group';        // Group conversation with multiple users
}
