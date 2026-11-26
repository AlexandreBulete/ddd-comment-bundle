<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Application\Command\DeleteComment;

use AlexandreBulete\DddCommentBundle\Domain\Exception\CommentNotFoundException;
use AlexandreBulete\DddCommentBundle\Domain\Model\Comment;
use AlexandreBulete\DddCommentBundle\Domain\Repository\CommentRepositoryInterface;
use AlexandreBulete\DddFoundation\Application\Command\AsCommandHandler;

#[AsCommandHandler]
final readonly class DeleteCommentHandler
{
    public function __construct(
        private CommentRepositoryInterface $comments,
    ) {}

    public function __invoke(DeleteCommentCommand $command): void
    {
        $comment = $this->comments->findById($command->id);
        if (!$comment instanceof Comment) {
            throw new CommentNotFoundException((string) $command->id);
        }

        $comment->delete();
        $this->comments->remove($comment);
    }
}
