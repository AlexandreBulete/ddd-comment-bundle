<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Application\Service;

use AlexandreBulete\DddCommentBundle\Domain\Exception\CommentsClosedException;
use AlexandreBulete\DddCommentBundle\Domain\Repository\CommentSettingsRepositoryInterface;
use AlexandreBulete\DddCommentBundle\Domain\Repository\CommentThreadRepositoryInterface;
use AlexandreBulete\DddCommentBundle\Domain\Service\CommentKindCatalogInterface;
use AlexandreBulete\DddCommentBundle\Domain\ValueObject\CommentTarget;

/**
 * Whether a content takes comments: its kind is declared and open in the
 * settings, and its own thread is not closed.
 */
final readonly class CommentGate
{
    public function __construct(
        private CommentKindCatalogInterface $kinds,
        private CommentSettingsRepositoryInterface $settings,
        private CommentThreadRepositoryInterface $threads,
    ) {}

    public function isOpen(CommentTarget $target): bool
    {
        return $this->kinds->has($target->kind)
            && $this->settings->get()->takesCommentsOn($target->kind)
            && $this->threads->findByTarget($target)?->closed !== true;
    }

    public function assertOpen(CommentTarget $target): void
    {
        if (!$this->isOpen($target)) {
            throw new CommentsClosedException((string) $target);
        }
    }
}
