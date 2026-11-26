<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Domain\Model;

use AlexandreBulete\DddCommentBundle\Domain\Event\CommentApproved;
use AlexandreBulete\DddCommentBundle\Domain\Event\CommentDeleted;
use AlexandreBulete\DddCommentBundle\Domain\Event\CommentHeld;
use AlexandreBulete\DddCommentBundle\Domain\Event\CommentMarkedAsSpam;
use AlexandreBulete\DddCommentBundle\Domain\Event\CommentPosted;
use AlexandreBulete\DddCommentBundle\Domain\ValueObject\CommentId;
use AlexandreBulete\DddCommentBundle\Domain\ValueObject\CommentStatus;
use AlexandreBulete\DddCommentBundle\Domain\ValueObject\CommentTarget;
use AlexandreBulete\DddFoundation\Domain\Model\RecordsEvents;

/**
 * What a visitor wrote under a content: a name, a text. No email, no
 * address: nothing kept that is not shown.
 */
final class Comment
{
    use RecordsEvents;

    public const int NAME_MAX_LENGTH = 60;
    public const int BODY_MAX_LENGTH = 3000;
    public const int REASON_MAX_LENGTH = 120;

    /**
     * @param list<string> $reasons why it was held on arrival, for the moderator
     */
    private function __construct(
        public private(set) CommentId $id,
        public private(set) CommentTarget $target,
        public private(set) string $authorName,
        public private(set) string $body,
        public private(set) CommentStatus $status,
        public private(set) array $reasons,
        public private(set) \DateTimeImmutable $postedAt,
        public private(set) ?\DateTimeImmutable $moderatedAt,
    ) {}

    /**
     * @param list<string> $reasons
     */
    public static function post(
        CommentId $id,
        CommentTarget $target,
        string $authorName,
        string $body,
        CommentStatus $status,
        array $reasons,
        \DateTimeImmutable $at,
    ): self {
        $comment = new self(
            $id,
            $target,
            self::text($authorName, 'name', self::NAME_MAX_LENGTH),
            self::text($body, 'comment', self::BODY_MAX_LENGTH),
            $status,
            array_map(static fn (string $reason): string => mb_substr($reason, 0, self::REASON_MAX_LENGTH), $reasons),
            $at,
            null,
        );
        $comment->recordEvent(new CommentPosted((string) $id, (string) $target, $status->value));

        return $comment;
    }

    public function approve(\DateTimeImmutable $at): void
    {
        if ($this->moveTo(CommentStatus::Approved, $at)) {
            $this->recordEvent(new CommentApproved((string) $this->id, (string) $this->target));
        }
    }

    public function hold(\DateTimeImmutable $at): void
    {
        if ($this->moveTo(CommentStatus::Pending, $at)) {
            $this->recordEvent(new CommentHeld((string) $this->id, (string) $this->target));
        }
    }

    public function markAsSpam(\DateTimeImmutable $at): void
    {
        if ($this->moveTo(CommentStatus::Spam, $at)) {
            $this->recordEvent(new CommentMarkedAsSpam((string) $this->id, (string) $this->target));
        }
    }

    /**
     * Records the deletion; the repository deletes.
     */
    public function delete(): void
    {
        $this->recordEvent(new CommentDeleted((string) $this->id, (string) $this->target));
    }

    public function isShown(): bool
    {
        return $this->status === CommentStatus::Approved;
    }

    private function moveTo(CommentStatus $status, \DateTimeImmutable $at): bool
    {
        if ($status === $this->status) {
            return false;
        }
        $this->status = $status;
        $this->moderatedAt = $at;

        return true;
    }

    private static function text(string $value, string $what, int $max): string
    {
        // Line breaks kept (a comment has paragraphs), runs of blank lines
        // and trailing spaces dropped.
        $value = trim((string) preg_replace(["/[ \t]+\n/", "/\n{3,}/"], ["\n", "\n\n"], str_replace("\r\n", "\n", $value)));
        if ($value === '') {
            throw new \InvalidArgumentException(sprintf('A comment needs a %s.', $what));
        }
        if (mb_strlen($value) > $max) {
            throw new \InvalidArgumentException(sprintf('A comment %s has %d characters at most.', $what, $max));
        }

        return $value;
    }
}
