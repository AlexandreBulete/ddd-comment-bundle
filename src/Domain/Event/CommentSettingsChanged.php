<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Domain\Event;

use AlexandreBulete\DddFoundation\Domain\Event\DomainEvent;

/**
 * The moderation rules changed.
 */
final readonly class CommentSettingsChanged implements DomainEvent
{
}
