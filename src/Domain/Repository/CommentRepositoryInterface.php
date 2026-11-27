<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Domain\Repository;

use AlexandreBulete\DddCommentBundle\Domain\Model\Comment;
use AlexandreBulete\DddCommentBundle\Domain\ValueObject\CommentStatus;
use AlexandreBulete\DddCommentBundle\Domain\ValueObject\CommentTarget;
use AlexandreBulete\DddFoundation\Domain\Repository\RepositoryInterface;

/**
 * @extends RepositoryInterface<Comment>
 */
interface CommentRepositoryInterface extends RepositoryInterface
{
    public function save(Comment $comment): void;

    public function remove(Comment $comment): void;

    /**
     * The comments shown under a content, oldest first.
     *
     * @return list<Comment>
     */
    public function approvedFor(CommentTarget $target): array;

    public function countWithStatus(CommentStatus $status): int;

    /**
     * How many comments a content has, by status (missing: none).
     *
     * @return array<string, int> status value => count
     */
    public function countByStatusFor(CommentTarget $target): array;
}
