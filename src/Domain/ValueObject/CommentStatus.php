<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Domain\ValueObject;

/**
 * Where a comment stands. Only an approved one is shown.
 */
enum CommentStatus: string
{
    // Waits for a moderator.
    case Pending = 'pending';
    // Shown under its content.
    case Approved = 'approved';
    // Held as spam: kept, so that a false positive can still be approved.
    case Spam = 'spam';
}
