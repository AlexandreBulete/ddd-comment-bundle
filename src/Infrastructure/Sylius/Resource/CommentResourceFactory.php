<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Infrastructure\Sylius\Resource;

use AlexandreBulete\DddCommentBundle\Domain\Model\Comment;
use AlexandreBulete\DddCommentBundle\Domain\Repository\CommentThreadRepositoryInterface;
use AlexandreBulete\DddCommentBundle\Infrastructure\Symfony\CommentForm;
use AlexandreBulete\DddCommentBundle\Infrastructure\Target\CommentTargets;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Builds resources with what the back office prints as is: the translated
 * status, the commented content's title, the reasons it was held.
 */
final readonly class CommentResourceFactory
{
    private const int EXCERPT_LENGTH = 140;

    public function __construct(
        private CommentTargets $targets,
        private CommentThreadRepositoryInterface $threads,
        private TranslatorInterface $translator,
    ) {}

    /**
     * One lookup per kind of content, whatever the number of comments.
     *
     * @param list<Comment> $comments
     *
     * @return list<CommentResource>
     */
    public function fromModels(array $comments): array
    {
        $described = $this->targets->describe(array_map(static fn (Comment $comment) => $comment->target, $comments));

        $resources = [];
        foreach ($comments as $comment) {
            $target = $described[(string) $comment->target] ?? null;
            $body = (string) preg_replace('/\s+/', ' ', $comment->body);
            $resources[] = new CommentResource(
                id: $comment->id->value(),
                authorName: $comment->authorName,
                body: $comment->body,
                excerpt: mb_strlen($body) > self::EXCERPT_LENGTH ? rtrim(mb_substr($body, 0, self::EXCERPT_LENGTH - 1)) . '…' : $body,
                postedAt: $comment->postedAt,
                targetKind: $comment->target->kind,
                targetReference: $comment->target->reference,
                targetTitle: $target !== null
                    ? $target->title
                    : $this->translator->trans('comment.comment.target_gone', ['%kind%' => $this->translator->trans($this->targets->label($comment->target->kind))]),
                targetUrl: $target?->url,
                reasons: implode(', ', array_map($this->reason(...), $comment->reasons)),
                status: $comment->status,
                statusLabel: $this->translator->trans('comment.comment.status_' . $comment->status->value),
            );
        }

        return $resources;
    }

    /**
     * The spam checks write their reasons in English, for logs; the back
     * office reads them in its language. An unknown one shows as written.
     */
    private function reason(string $reason): string
    {
        return match (true) {
            preg_match('/^(\d+) links$/', $reason, $m) === 1 => $this->translator->trans('comment.reason.links', ['%count%' => (int) $m[1]]),
            preg_match('/^banned word "(.*)"$/', $reason, $m) === 1 => $this->translator->trans('comment.reason.banned_word', ['%word%' => $m[1]]),
            $reason === CommentForm::SUSPICIOUS => $this->translator->trans('comment.reason.suspicious'),
            default => $reason,
        };
    }

    /**
     * With whether its content still takes comments, for the moderation screen.
     */
    public function fromModel(Comment $comment): CommentResource
    {
        [$resource] = $this->fromModels([$comment]);
        $resource->threadClosed = $this->threads->findByTarget($comment->target)?->closed === true;

        return $resource;
    }
}
