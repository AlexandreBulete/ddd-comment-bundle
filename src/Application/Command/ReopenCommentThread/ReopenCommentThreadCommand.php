<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Application\Command\ReopenCommentThread;

use AlexandreBulete\DddCommentBundle\Domain\ValueObject\CommentTarget;
use AlexandreBulete\DddFoundation\Application\Authorization\Permission;
use AlexandreBulete\DddFoundation\Application\Command\CommandInterface;

/**
 * Lets a content take comments again.
 *
 * @implements CommandInterface<void>
 */
#[Permission('comment.moderate')]
final readonly class ReopenCommentThreadCommand implements CommandInterface
{
    public function __construct(
        public CommentTarget $target,
    ) {}
}
