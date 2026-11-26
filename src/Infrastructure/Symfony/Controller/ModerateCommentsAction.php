<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Infrastructure\Symfony\Controller;

use AlexandreBulete\DddCommentBundle\Application\Command\ApproveComment\ApproveCommentCommand;
use AlexandreBulete\DddCommentBundle\Application\Command\HoldComment\HoldCommentCommand;
use AlexandreBulete\DddCommentBundle\Application\Command\MarkCommentAsSpam\MarkCommentAsSpamCommand;
use AlexandreBulete\DddCommentBundle\Domain\Exception\CommentNotFoundException;
use AlexandreBulete\DddCommentBundle\Domain\ValueObject\CommentId;
use AlexandreBulete\DddFoundation\Application\Command\CommandBusInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\FlashBagAwareSessionInterface;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Approves, holds or marks as spam the comments ticked in the grid, then
 * goes back to the list as it was filtered. One command per comment: the
 * permission and the events are the same as one by one.
 */
final readonly class ModerateCommentsAction
{
    public const string CSRF_ID = 'comment_moderate';
    public const string BULK_ACTION_TYPE = 'comment_moderate';
    public const string APPROVE = 'approve';
    public const string HOLD = 'hold';
    public const string SPAM = 'spam';

    public function __construct(
        private CommandBusInterface $commandBus,
        private CsrfTokenManagerInterface $csrf,
        private UrlGeneratorInterface $urls,
        private TranslatorInterface $translator,
    ) {}

    #[Route(path: '/admin/comments/moderate', name: 'comment_admin_comment_moderate', methods: ['POST'])]
    public function __invoke(Request $request): RedirectResponse
    {
        if (!$this->csrf->isTokenValid(new CsrfToken(self::CSRF_ID, $request->request->getString('_csrf_token')))) {
            throw new AccessDeniedHttpException('Invalid CSRF token.');
        }

        $decision = $request->request->getString('decision');
        if (!in_array($decision, [self::APPROVE, self::HOLD, self::SPAM], true)) {
            throw new BadRequestHttpException('Unknown moderation decision.');
        }

        $done = 0;
        foreach ($request->request->all('ids') as $id) {
            if (!is_string($id)) {
                continue;
            }
            $commentId = CommentId::fromString($id);
            try {
                $this->commandBus->dispatch(match ($decision) {
                    self::APPROVE => new ApproveCommentCommand($commentId),
                    self::HOLD => new HoldCommentCommand($commentId),
                    default => new MarkCommentAsSpamCommand($commentId),
                });
                ++$done;
            } catch (CommentNotFoundException) {
                // Deleted meanwhile, in another tab: nothing to decide.
            }
        }

        $session = $request->getSession();
        if ($session instanceof FlashBagAwareSessionInterface) {
            $session->getFlashBag()->add('success', $this->translator->trans('comment.moderated.' . $decision, ['%count%' => $done], 'flashes'));
        }

        return new RedirectResponse($this->backToList($request));
    }

    /**
     * The list as filtered, when the form came from it; never elsewhere.
     */
    private function backToList(Request $request): string
    {
        $list = $this->urls->generate('comment_admin_comment_index');
        $back = $request->request->getString('back');

        return str_starts_with($back, $list) && !str_contains($back, '//') ? $back : $list;
    }
}
