<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Infrastructure\Symfony;

use AlexandreBulete\DddCommentBundle\Application\Command\PostComment\PostCommentCommand;
use AlexandreBulete\DddCommentBundle\Domain\Exception\CommentsClosedException;
use AlexandreBulete\DddCommentBundle\Domain\Model\Comment;
use AlexandreBulete\DddCommentBundle\Domain\Model\CommentSettings;
use AlexandreBulete\DddCommentBundle\Domain\Repository\CommentSettingsRepositoryInterface;
use AlexandreBulete\DddCommentBundle\Domain\ValueObject\CommentId;
use AlexandreBulete\DddCommentBundle\Domain\ValueObject\CommentTarget;
use AlexandreBulete\DddCommentBundle\Infrastructure\Symfony\Form\CommentFormData;
use AlexandreBulete\DddCommentBundle\Infrastructure\Symfony\Form\CommentFormType;
use AlexandreBulete\DddAntispamBundle\ContentInspector;
use AlexandreBulete\DddAntispamBundle\ContentRules;
use AlexandreBulete\DddAntispamBundle\SpamGuard;
use AlexandreBulete\DddAntispamBundle\SpamPolicy;
use AlexandreBulete\DddAntispamBundle\Submission;
use AlexandreBulete\DddAntispamBundle\Verdict;
use AlexandreBulete\DddFoundation\Application\Command\CommandBusInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * The public side of the bundle, for the application's controller:
 *
 *     $target = new CommentTarget('review', $id);
 *     $form = $commentForm->create();
 *     if ($commentForm->handle($form, $request, $target)->isPosted()) {
 *         return $this->redirect(…);
 *     }
 *
 * The spam checks run before anything is kept: a robot (trap, too fast,
 * replayed form) is answered as if held and nothing is kept; a suspicious
 * comment (too many links, a banned word, a low reCAPTCHA score) is kept as
 * spam with its reasons, for a moderator to rescue.
 */
final readonly class CommentForm
{
    /** Signs the form's timing token and names its reCAPTCHA action. */
    public const string PURPOSE = 'comment';

    /** The reason kept when the checks doubt the submission itself. */
    public const string SUSPICIOUS = 'suspicious submission';

    private SpamPolicy $policy;

    public function __construct(
        private FormFactoryInterface $forms,
        private SpamGuard $guard,
        private CommandBusInterface $commandBus,
        private CommentSettingsRepositoryInterface $settings,
        private TranslatorInterface $translator,
        #[Autowire(service: 'limiter.comment_form')]
        RateLimiterFactoryInterface $limiter,
        #[Autowire(param: 'comment.spam.min_seconds')]
        int $minSeconds,
        #[Autowire(param: 'comment.spam.max_age')]
        int $maxAge,
    ) {
        $this->policy = new SpamPolicy(self::PURPOSE, $limiter, $minSeconds, $maxAge);
    }

    /**
     * @param array<string, mixed> $options
     *
     * @return FormInterface<mixed>
     */
    public function create(array $options = []): FormInterface
    {
        return $this->forms->create(CommentFormType::class, new CommentFormData(), $options);
    }

    /**
     * @param FormInterface<mixed> $form
     */
    public function handle(FormInterface $form, Request $request, CommentTarget $target): CommentOutcome
    {
        $form->handleRequest($request);
        if (!$form->isSubmitted()) {
            return CommentOutcome::Pending;
        }
        if (!$form->isValid()) {
            return CommentOutcome::Invalid;
        }

        $verdict = $this->guard->judge(Submission::fromForm($form->get('antispam'), $request), $this->policy);
        if ($verdict === Verdict::TooMany) {
            $form->addError(new FormError($this->translator->trans('comment.form.too_many', [], 'validators')));

            return CommentOutcome::TooMany;
        }
        if ($verdict === Verdict::Robot) {
            return CommentOutcome::Held;
        }

        $data = $form->getData();
        \assert($data instanceof CommentFormData);
        $body = (string) $data->body;

        $settings = $this->settings->get();
        $reasons = ContentInspector::reasons((string) $data->name . "\n" . $body, self::rules($settings));
        if ($verdict === Verdict::Suspicious) {
            $reasons[] = self::SUSPICIOUS;
        }

        try {
            /** @var Comment $comment */
            $comment = $this->commandBus->dispatch(new PostCommentCommand(
                id: CommentId::generate(),
                target: $target,
                authorName: (string) $data->name,
                body: $body,
                reasons: $reasons,
            ));
        } catch (CommentsClosedException) {
            $form->addError(new FormError($this->translator->trans('comment.form.closed', [], 'validators')));

            return CommentOutcome::Closed;
        }

        return $comment->isShown() ? CommentOutcome::Published : CommentOutcome::Held;
    }

    private static function rules(CommentSettings $settings): ContentRules
    {
        return new ContentRules($settings->maxLinks, $settings->bannedWords);
    }
}
