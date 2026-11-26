<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Application\Command\PostComment;

use AlexandreBulete\DddCommentBundle\Domain\Model\Comment;
use AlexandreBulete\DddCommentBundle\Domain\ValueObject\CommentId;
use AlexandreBulete\DddCommentBundle\Domain\ValueObject\CommentTarget;
use AlexandreBulete\DddFoundation\Application\Authorization\PublicAccess;
use AlexandreBulete\DddFoundation\Application\Command\CommandInterface;

/**
 * Keeps what a visitor wrote under a content. Open to anyone: the form, not
 * a permission, is the gate. `reasons`: why the spam checks found it
 * suspicious, if they did — it is then held as spam.
 *
 * @implements CommandInterface<Comment>
 */
#[PublicAccess]
final readonly class PostCommentCommand implements CommandInterface
{
    /**
     * @param list<string> $reasons
     */
    public function __construct(
        public CommentId $id,
        public CommentTarget $target,
        public string $authorName,
        public string $body,
        public array $reasons = [],
    ) {}
}
