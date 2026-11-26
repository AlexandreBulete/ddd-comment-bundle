<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Application\Command\ApproveComment;

use AlexandreBulete\DddCommentBundle\Domain\Model\Comment;
use AlexandreBulete\DddCommentBundle\Domain\ValueObject\CommentId;
use AlexandreBulete\DddFoundation\Application\Authorization\Permission;
use AlexandreBulete\DddFoundation\Application\Command\CommandInterface;

/**
 * Lets a comment show under its content.
 *
 * @implements CommandInterface<Comment>
 */
#[Permission('comment.moderate')]
final readonly class ApproveCommentCommand implements CommandInterface
{
    public function __construct(
        public CommentId $id,
    ) {}
}
