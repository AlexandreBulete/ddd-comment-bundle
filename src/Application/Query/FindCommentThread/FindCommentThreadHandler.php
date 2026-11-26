<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Application\Query\FindCommentThread;

use AlexandreBulete\DddCommentBundle\Application\Service\CommentGate;
use AlexandreBulete\DddCommentBundle\Domain\Repository\CommentRepositoryInterface;
use AlexandreBulete\DddFoundation\Application\Query\AsQueryHandler;

#[AsQueryHandler]
final readonly class FindCommentThreadHandler
{
    public function __construct(
        private CommentRepositoryInterface $comments,
        private CommentGate $gate,
    ) {}

    public function __invoke(FindCommentThreadQuery $query): CommentThreadView
    {
        return new CommentThreadView($this->comments->approvedFor($query->target), $this->gate->isOpen($query->target));
    }
}
