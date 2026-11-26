<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Domain\Exception;

final class CommentNotFoundException extends \DomainException
{
    public function __construct(
        public readonly string $commentId,
    ) {
        parent::__construct(sprintf('No comment "%s".', $commentId));
    }
}
