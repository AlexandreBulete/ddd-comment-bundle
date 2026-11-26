<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Domain\Exception;

/**
 * The content takes no comments: its kind is not open, or its thread is
 * closed.
 */
final class CommentsClosedException extends \DomainException
{
    public function __construct(
        public readonly string $target,
    ) {
        parent::__construct(sprintf('"%s" takes no comments.', $target));
    }
}
