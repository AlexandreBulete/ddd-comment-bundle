<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Domain\Event;

use AlexandreBulete\DddFoundation\Domain\Event\DomainEvent;

/**
 * A content takes no more comments; those already shown stay.
 */
final readonly class CommentThreadClosed implements DomainEvent
{
    public function __construct(
        public string $target,
    ) {}
}
