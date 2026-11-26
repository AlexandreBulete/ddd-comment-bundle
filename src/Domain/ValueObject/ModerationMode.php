<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Domain\ValueObject;

/**
 * Whether a comment needs a person before it shows. Either way, what looks
 * like spam is held.
 */
enum ModerationMode: string
{
    // Every comment waits for a moderator.
    case Manual = 'manual';
    // A comment shows at once, unless it looks like spam.
    case Automatic = 'automatic';
}
