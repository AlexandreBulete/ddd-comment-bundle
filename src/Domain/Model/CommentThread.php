<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Domain\Model;

use AlexandreBulete\DddCommentBundle\Domain\Event\CommentThreadClosed;
use AlexandreBulete\DddCommentBundle\Domain\Event\CommentThreadReopened;
use AlexandreBulete\DddCommentBundle\Domain\ValueObject\CommentTarget;
use AlexandreBulete\DddCommentBundle\Domain\ValueObject\CommentThreadId;
use AlexandreBulete\DddFoundation\Domain\Model\RecordsEvents;

/**
 * The comments of one content, as a whole: open or closed. Exists only once
 * someone closed it; a content without a thread is open.
 */
final class CommentThread
{
    use RecordsEvents;

    private function __construct(
        public private(set) CommentThreadId $id,
        public private(set) CommentTarget $target,
        public private(set) bool $closed,
        public private(set) \DateTimeImmutable $updatedAt,
    ) {}

    public static function closedOn(CommentThreadId $id, CommentTarget $target, \DateTimeImmutable $at): self
    {
        $thread = new self($id, $target, true, $at);
        $thread->recordEvent(new CommentThreadClosed((string) $target));

        return $thread;
    }

    public function close(\DateTimeImmutable $at): void
    {
        if ($this->closed) {
            return;
        }
        $this->closed = true;
        $this->updatedAt = $at;
        $this->recordEvent(new CommentThreadClosed((string) $this->target));
    }

    public function reopen(\DateTimeImmutable $at): void
    {
        if (!$this->closed) {
            return;
        }
        $this->closed = false;
        $this->updatedAt = $at;
        $this->recordEvent(new CommentThreadReopened((string) $this->target));
    }
}
