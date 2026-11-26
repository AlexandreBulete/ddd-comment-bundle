<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Application\Query\FindComment;

use AlexandreBulete\DddCommentBundle\Domain\Model\Comment;
use AlexandreBulete\DddCommentBundle\Domain\ValueObject\CommentId;
use AlexandreBulete\DddFoundation\Application\Authorization\Permission;
use AlexandreBulete\DddFoundation\Application\Query\QueryInterface;

/**
 * @implements QueryInterface<Comment>
 */
#[Permission('comment.read')]
final readonly class FindCommentQuery implements QueryInterface
{
    public function __construct(
        public CommentId $id,
    ) {}
}
