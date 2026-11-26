<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Domain\Event;

use AlexandreBulete\DddFoundation\Domain\Event\DomainEvent;

/**
 * A comment went back to the moderation queue.
 */
final readonly class CommentHeld implements DomainEvent
{
    public function __construct(
        public string $commentId,
        public string $target,
    ) {}
}
