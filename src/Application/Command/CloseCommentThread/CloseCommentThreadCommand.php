<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Application\Command\CloseCommentThread;

use AlexandreBulete\DddCommentBundle\Domain\ValueObject\CommentTarget;
use AlexandreBulete\DddFoundation\Application\Authorization\Permission;
use AlexandreBulete\DddFoundation\Application\Command\CommandInterface;

/**
 * Stops a content from taking comments; those shown stay.
 *
 * @implements CommandInterface<void>
 */
#[Permission('comment.moderate')]
final readonly class CloseCommentThreadCommand implements CommandInterface
{
    public function __construct(
        public CommentTarget $target,
    ) {}
}
