<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Domain\Event;

use AlexandreBulete\DddFoundation\Domain\Event\DomainEvent;

/**
 * A content takes comments again.
 */
final readonly class CommentThreadReopened implements DomainEvent
{
    public function __construct(
        public string $target,
    ) {}
}
