<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Application\Query\FindCommentSummary;

use AlexandreBulete\DddCommentBundle\Domain\ValueObject\CommentTarget;
use AlexandreBulete\DddFoundation\Application\Authorization\Permission;
use AlexandreBulete\DddFoundation\Application\Query\QueryInterface;

/**
 * Where a content stands with its comments, for its back-office page.
 *
 * @implements QueryInterface<CommentSummary>
 */
#[Permission('comment.read')]
final readonly class FindCommentSummaryQuery implements QueryInterface
{
    public function __construct(
        public CommentTarget $target,
    ) {}
}
