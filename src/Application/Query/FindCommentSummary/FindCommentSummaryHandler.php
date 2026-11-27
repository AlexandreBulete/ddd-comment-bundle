<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Application\Query\FindCommentSummary;

use AlexandreBulete\DddCommentBundle\Domain\Repository\CommentRepositoryInterface;
use AlexandreBulete\DddCommentBundle\Domain\Repository\CommentSettingsRepositoryInterface;
use AlexandreBulete\DddCommentBundle\Domain\Repository\CommentThreadRepositoryInterface;
use AlexandreBulete\DddCommentBundle\Domain\ValueObject\CommentStatus;
use AlexandreBulete\DddFoundation\Application\Query\AsQueryHandler;

#[AsQueryHandler]
final readonly class FindCommentSummaryHandler
{
    public function __construct(
        private CommentRepositoryInterface $comments,
        private CommentThreadRepositoryInterface $threads,
        private CommentSettingsRepositoryInterface $settings,
    ) {}

    public function __invoke(FindCommentSummaryQuery $query): CommentSummary
    {
        $counts = $this->comments->countByStatusFor($query->target);

        return new CommentSummary(
            closed: $this->threads->findByTarget($query->target)?->closed === true,
            takesAny: $this->settings->get()->takesCommentsOn($query->target->kind),
            approved: $counts[CommentStatus::Approved->value] ?? 0,
            pending: $counts[CommentStatus::Pending->value] ?? 0,
        );
    }
}
