<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Application\Query\FindComment;

use AlexandreBulete\DddCommentBundle\Domain\Exception\CommentNotFoundException;
use AlexandreBulete\DddCommentBundle\Domain\Model\Comment;
use AlexandreBulete\DddCommentBundle\Domain\Repository\CommentRepositoryInterface;
use AlexandreBulete\DddFoundation\Application\Query\AsQueryHandler;

#[AsQueryHandler]
final readonly class FindCommentHandler
{
    public function __construct(
        private CommentRepositoryInterface $comments,
    ) {}

    public function __invoke(FindCommentQuery $query): Comment
    {
        $comment = $this->comments->findById($query->id);

        return $comment instanceof Comment ? $comment : throw new CommentNotFoundException((string) $query->id);
    }
}
