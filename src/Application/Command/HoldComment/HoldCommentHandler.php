<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Application\Command\HoldComment;

use AlexandreBulete\DddCommentBundle\Domain\Exception\CommentNotFoundException;
use AlexandreBulete\DddCommentBundle\Domain\Model\Comment;
use AlexandreBulete\DddCommentBundle\Domain\Repository\CommentRepositoryInterface;
use AlexandreBulete\DddFoundation\Application\Command\AsCommandHandler;
use Psr\Clock\ClockInterface;

#[AsCommandHandler]
final readonly class HoldCommentHandler
{
    public function __construct(
        private CommentRepositoryInterface $comments,
        private ClockInterface $clock,
    ) {}

    public function __invoke(HoldCommentCommand $command): Comment
    {
        $comment = $this->comments->findById($command->id);
        if (!$comment instanceof Comment) {
            throw new CommentNotFoundException((string) $command->id);
        }

        $comment->hold($this->clock->now());
        $this->comments->save($comment);

        return $comment;
    }
}
