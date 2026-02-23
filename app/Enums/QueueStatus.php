<?php

namespace App\Enums;

enum QueueStatus: string
{
    case WAITING = 'waiting';
    case IN_PROGRESS = 'in_progress';
    case DONE = 'done';
    case CANCELLED = 'cancelled';
    case NO_SHOW = 'no_show';

    /**
     * All statuses that indicate the ticket is still in the queue.
     */
    public static function active(): array
    {
        return [
            self::WAITING,
            self::IN_PROGRESS,
        ];
    }

    /**
     * All terminal statuses for a ticket.
     */
    public static function terminal(): array
    {
        return [
            self::DONE,
            self::CANCELLED,
            self::NO_SHOW,
        ];
    }

    /**
     * Determine if the current status still represents an open queue slot.
     */
    public function isActive(): bool
    {
        return in_array($this, self::active(), true);
    }
}
