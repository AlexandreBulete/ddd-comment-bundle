<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Domain\Event;

use AlexandreBulete\DddFoundation\Domain\Event\DomainEvent;

/**
 * A moderator let a comment show.
 */
final readonly class CommentApproved implements DomainEvent
{
    public function __construct(
        public string $commentId,
        public string $target,
    ) {}
}
