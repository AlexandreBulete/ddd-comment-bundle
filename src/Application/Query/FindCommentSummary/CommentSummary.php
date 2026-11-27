<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Application\Query\FindCommentSummary;

final readonly class CommentSummary
{
    /**
     * @param bool $closed   closed by hand on this content
     * @param bool $takesAny the site takes comments on this kind of content
     */
    public function __construct(
        public bool $closed,
        public bool $takesAny,
        public int $approved,
        public int $pending,
    ) {}

    public function total(): int
    {
        return $this->approved + $this->pending;
    }
}
