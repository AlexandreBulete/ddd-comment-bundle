<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Application\Command\ReopenCommentThread;

use AlexandreBulete\DddCommentBundle\Domain\Repository\CommentThreadRepositoryInterface;
use AlexandreBulete\DddFoundation\Application\Command\AsCommandHandler;
use Psr\Clock\ClockInterface;

#[AsCommandHandler]
final readonly class ReopenCommentThreadHandler
{
    public function __construct(
        private CommentThreadRepositoryInterface $threads,
        private ClockInterface $clock,
    ) {}

    public function __invoke(ReopenCommentThreadCommand $command): void
    {
        $thread = $this->threads->findByTarget($command->target);
        if ($thread === null) {
            return;
        }
        $thread->reopen($this->clock->now());
        $this->threads->save($thread);
    }
}
