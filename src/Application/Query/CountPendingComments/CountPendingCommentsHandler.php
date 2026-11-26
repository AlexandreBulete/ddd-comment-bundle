<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Application\Query\CountPendingComments;

use AlexandreBulete\DddCommentBundle\Domain\Repository\CommentRepositoryInterface;
use AlexandreBulete\DddCommentBundle\Domain\ValueObject\CommentStatus;
use AlexandreBulete\DddFoundation\Application\Query\AsQueryHandler;

#[AsQueryHandler]
final readonly class CountPendingCommentsHandler
{
    public function __construct(
        private CommentRepositoryInterface $comments,
    ) {}

    public function __invoke(CountPendingCommentsQuery $query): int
    {
        return $this->comments->countWithStatus(CommentStatus::Pending);
    }
}
