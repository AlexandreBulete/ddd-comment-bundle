<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Application\Query\FindCommentThread;

use AlexandreBulete\DddCommentBundle\Domain\ValueObject\CommentTarget;
use AlexandreBulete\DddFoundation\Application\Authorization\PublicAccess;
use AlexandreBulete\DddFoundation\Application\Query\QueryInterface;

/**
 * What a visitor sees under a content: the approved comments, and whether
 * the form is there.
 *
 * @implements QueryInterface<CommentThreadView>
 */
#[PublicAccess]
final readonly class FindCommentThreadQuery implements QueryInterface
{
    public function __construct(
        public CommentTarget $target,
    ) {}
}
