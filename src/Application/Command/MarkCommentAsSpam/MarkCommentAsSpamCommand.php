<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Application\Command\MarkCommentAsSpam;

use AlexandreBulete\DddCommentBundle\Domain\Model\Comment;
use AlexandreBulete\DddCommentBundle\Domain\ValueObject\CommentId;
use AlexandreBulete\DddFoundation\Application\Authorization\Permission;
use AlexandreBulete\DddFoundation\Application\Command\CommandInterface;

/**
 * Holds a comment as spam: it no longer shows, and stays out of the queue.
 *
 * @implements CommandInterface<Comment>
 */
#[Permission('comment.moderate')]
final readonly class MarkCommentAsSpamCommand implements CommandInterface
{
    public function __construct(
        public CommentId $id,
    ) {}
}
