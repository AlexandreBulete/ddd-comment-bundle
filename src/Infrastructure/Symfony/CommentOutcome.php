<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Infrastructure\Symfony;

enum CommentOutcome
{
    // Shown, not sent yet.
    case Pending;
    // Sent back with errors to fix.
    case Invalid;
    // Too many comments from this address lately: the form says so.
    case TooMany;
    // The content takes no comments (any more).
    case Closed;
    // Shown at once, under the content.
    case Published;
    // Waits for a moderator. Also what a robot or a spammer is told: they
    // learn nothing from the answer.
    case Held;

    public function isPosted(): bool
    {
        return $this === self::Published || $this === self::Held;
    }
}
