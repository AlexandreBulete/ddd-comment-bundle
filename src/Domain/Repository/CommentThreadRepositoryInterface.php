<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Domain\Repository;

use AlexandreBulete\DddCommentBundle\Domain\Model\CommentThread;
use AlexandreBulete\DddCommentBundle\Domain\ValueObject\CommentTarget;

interface CommentThreadRepositoryInterface
{
    public function findByTarget(CommentTarget $target): ?CommentThread;

    public function save(CommentThread $thread): void;
}
