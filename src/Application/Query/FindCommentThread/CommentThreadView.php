<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Application\Query\FindCommentThread;

use AlexandreBulete\DddCommentBundle\Domain\Model\Comment;

/**
 * The comments shown under a content, and whether it takes more.
 */
final readonly class CommentThreadView
{
    /**
     * @param list<Comment> $comments oldest first
     */
    public function __construct(
        public array $comments,
        public bool $open,
    ) {}

    public function count(): int
    {
        return count($this->comments);
    }
}
