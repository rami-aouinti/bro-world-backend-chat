<?php

declare(strict_types=1);

namespace App\Domain\Enum;

/**
 * @package App\Domain\Enum
 * @author  Rami Aouinti <rami.aouinti@gmail.com>
 */
enum MessageStatusType: string
{
    case SENT = 'sent';
    case DELIVERED = 'delivered';
    case READ = 'read';
}
