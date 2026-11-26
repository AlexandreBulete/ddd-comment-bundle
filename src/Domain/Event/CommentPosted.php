<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Domain\Event;

use AlexandreBulete\DddFoundation\Domain\Event\DomainEvent;

/**
 * A visitor wrote. `status` says whether it shows at once, waits for a
 * moderator, or is held as spam; `target` is "kind:reference".
 */
final readonly class CommentPosted implements DomainEvent
{
    public function __construct(
        public string $commentId,
        public string $target,
        public string $status,
    ) {}
}
