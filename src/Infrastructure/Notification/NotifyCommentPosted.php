<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Infrastructure\Notification;

use AlexandreBulete\DddCommentBundle\Domain\Event\CommentPosted;
use AlexandreBulete\DddCommentBundle\Domain\ValueObject\CommentStatus;
use AlexandreBulete\DddNotificationBundle\Domain\ValueObject\Notification;
use AlexandreBulete\DddNotificationBundle\Application\Port\NotifierInterface;
use AlexandreBulete\DddNotificationBundle\Domain\ValueObject\Topic;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Routing\Exception\ExceptionInterface as RoutingException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Tells whoever subscribed to `comment.posted` that a comment came in —
 * waiting for them or already shown — on their channel. Loaded only when
 * alexandrebulete/ddd-notification-bundle is registered. Spam is left out.
 *
 * The notice never carries who wrote or what: a chat or an SMS gateway is a
 * third party, a visitor's words stay in the back office.
 */
#[AsEventListener]
final readonly class NotifyCommentPosted
{
    public const string TOPIC = 'comment.posted';

    public function __construct(
        private NotifierInterface $notifier,
        private TranslatorInterface $translator,
        private UrlGeneratorInterface $urls,
    ) {}

    public function __invoke(CommentPosted $event): void
    {
        $key = match ($event->status) {
            CommentStatus::Pending->value => 'pending',
            CommentStatus::Approved->value => 'published',
            default => null,
        };
        if ($key === null) {
            return;
        }

        try {
            $link = $this->urls->generate('comment_admin_comment_update', ['id' => $event->commentId], UrlGeneratorInterface::ABSOLUTE_URL);
            $body = $this->translator->trans('comment.notification.' . $key . '_with_link', ['%url%' => $link]);
        } catch (RoutingException) {
            // Back office off: nothing to link to.
            $body = $this->translator->trans('comment.notification.' . $key);
        }

        $this->notifier->notify(new Notification(
            new Topic(self::TOPIC),
            $this->translator->trans('comment.notification.subject'),
            $body,
        ));
    }
}
