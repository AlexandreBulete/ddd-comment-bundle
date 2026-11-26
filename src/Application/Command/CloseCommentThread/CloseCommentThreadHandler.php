<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Application\Command\CloseCommentThread;

use AlexandreBulete\DddCommentBundle\Domain\Model\CommentThread;
use AlexandreBulete\DddCommentBundle\Domain\Repository\CommentThreadRepositoryInterface;
use AlexandreBulete\DddCommentBundle\Domain\ValueObject\CommentThreadId;
use AlexandreBulete\DddFoundation\Application\Command\AsCommandHandler;
use Psr\Clock\ClockInterface;

#[AsCommandHandler]
final readonly class CloseCommentThreadHandler
{
    public function __construct(
        private CommentThreadRepositoryInterface $threads,
        private ClockInterface $clock,
    ) {}

    public function __invoke(CloseCommentThreadCommand $command): void
    {
        $thread = $this->threads->findByTarget($command->target);
        if ($thread === null) {
            $thread = CommentThread::closedOn(CommentThreadId::generate(), $command->target, $this->clock->now());
        } else {
            $thread->close($this->clock->now());
        }
        $this->threads->save($thread);
    }
}
