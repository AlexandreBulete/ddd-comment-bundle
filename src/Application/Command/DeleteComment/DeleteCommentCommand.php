<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Application\Command\DeleteComment;

use AlexandreBulete\DddCommentBundle\Domain\ValueObject\CommentId;
use AlexandreBulete\DddFoundation\Application\Authorization\Permission;
use AlexandreBulete\DddFoundation\Application\Command\CommandInterface;

/**
 * Deletes a comment for good.
 *
 * @implements CommandInterface<void>
 */
#[Permission('comment.moderate')]
final readonly class DeleteCommentCommand implements CommandInterface
{
    public function __construct(
        public CommentId $id,
    ) {}
}
