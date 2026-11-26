<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Application\Command\PostComment;

use AlexandreBulete\DddCommentBundle\Application\Service\CommentGate;
use AlexandreBulete\DddCommentBundle\Domain\Model\Comment;
use AlexandreBulete\DddCommentBundle\Domain\Repository\CommentRepositoryInterface;
use AlexandreBulete\DddCommentBundle\Domain\Repository\CommentSettingsRepositoryInterface;
use AlexandreBulete\DddCommentBundle\Domain\ValueObject\CommentStatus;
use AlexandreBulete\DddCommentBundle\Domain\ValueObject\ModerationMode;
use AlexandreBulete\DddFoundation\Application\Command\AsCommandHandler;
use Psr\Clock\ClockInterface;

#[AsCommandHandler]
final readonly class PostCommentHandler
{
    public function __construct(
        private CommentRepositoryInterface $comments,
        private CommentSettingsRepositoryInterface $settings,
        private CommentGate $gate,
        private ClockInterface $clock,
    ) {}

    public function __invoke(PostCommentCommand $command): Comment
    {
        $this->gate->assertOpen($command->target);

        $status = match (true) {
            $command->reasons !== [] => CommentStatus::Spam,
            $this->settings->get()->moderation === ModerationMode::Automatic => CommentStatus::Approved,
            default => CommentStatus::Pending,
        };

        $comment = Comment::post($command->id, $command->target, $command->authorName, $command->body, $status, $command->reasons, $this->clock->now());
        $this->comments->save($comment);

        return $comment;
    }
}
