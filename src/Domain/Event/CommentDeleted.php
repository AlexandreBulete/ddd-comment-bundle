<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Domain\Event;

use AlexandreBulete\DddFoundation\Domain\Event\DomainEvent;

/**
 * A comment is gone for good.
 */
final readonly class CommentDeleted implements DomainEvent
{
    public function __construct(
        public string $commentId,
        public string $target,
    ) {}
}
