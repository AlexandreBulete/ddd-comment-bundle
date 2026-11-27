<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Infrastructure\Symfony\Form\Admin;

use AlexandreBulete\DddCommentBundle\Application\Command\CloseCommentThread\CloseCommentThreadCommand;
use AlexandreBulete\DddCommentBundle\Application\Command\ReopenCommentThread\ReopenCommentThreadCommand;
use AlexandreBulete\DddCommentBundle\Application\Query\FindCommentSummary\CommentSummary;
use AlexandreBulete\DddCommentBundle\Application\Query\FindCommentSummary\FindCommentSummaryQuery;
use AlexandreBulete\DddCommentBundle\Domain\ValueObject\CommentTarget;
use AlexandreBulete\DddFoundation\Application\Command\CommandBusInterface;
use AlexandreBulete\DddFoundation\Application\Query\QueryBusInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Form\AbstractTypeExtension;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Uid\AbstractUid;

/**
 * Adds a comments card to the back-office forms of commented contents
 * (`comment.forms`: form type => kind), once the content exists.
 */
final class CommentFormExtension extends AbstractTypeExtension
{
    public const string FIELD = 'comments';
    private const string LIST_ROUTE = 'comment_admin_comment_index';

    /**
     * @param array<class-string, string> $forms form type => kind of content
     */
    public function __construct(
        #[Autowire(param: 'comment.forms')]
        private readonly array $forms,
        private readonly QueryBusInterface $queryBus,
        private readonly CommandBusInterface $commandBus,
        private readonly UrlGeneratorInterface $urls,
        private readonly AuthorizationCheckerInterface $authorization,
    ) {}

    public static function getExtendedTypes(): iterable
    {
        return [FormType::class];
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $kind = $this->forms[$builder->getType()->getInnerType()::class] ?? null;
        if ($kind === null) {
            return;
        }

        $builder->addEventListener(FormEvents::POST_SET_DATA, function (FormEvent $event) use ($kind): void {
            $reference = self::reference($event->getData());
            // Nothing for whoever may not see comments; a switch they cannot use for
            // whoever may not moderate them.
            if ($reference === null || !$this->authorization->isGranted('comment.read')) {
                return;
            }
            $target = new CommentTarget($kind, $reference);
            /** @var CommentSummary $summary */
            $summary = $this->queryBus->ask(new FindCommentSummaryQuery($target));
            $event->getForm()->add(self::FIELD, CommentCardType::class, [
                'mapped' => false,
                'required' => false,
                'data' => ['open' => !$summary->closed],
                'summary' => $summary,
                'disabled' => !$this->authorization->isGranted('comment.moderate'),
                'list_url' => $this->urls->generate(self::LIST_ROUTE, ['criteria' => ['target.kind' => $kind, 'target.reference' => $reference]]),
                // Its own card, in the side column of a sectioned form (ddd-sylius-bundle).
                'section' => 'comments',
                'section_column' => 'side',
            ]);
        });

        $builder->addEventListener(FormEvents::POST_SUBMIT, function (FormEvent $event) use ($kind): void {
            $form = $event->getForm();
            $reference = self::reference($form->getData());
            if ($reference === null || !$form->has(self::FIELD) || !$form->isValid() || $form->get(self::FIELD)->isDisabled()) {
                return;
            }
            $card = $form->get(self::FIELD);
            $open = $card->get('open')->getData() === true;
            $before = $card->getConfig()->getOption('summary');
            if (!$before instanceof CommentSummary || $open !== $before->closed) {
                return; // unchanged
            }
            $target = new CommentTarget($kind, $reference);
            $this->commandBus->dispatch($open ? new ReopenCommentThreadCommand($target) : new CloseCommentThreadCommand($target));
        }, -10);
    }

    /**
     * The content's id, once it has one: a getter or a property `id`.
     */
    private static function reference(mixed $data): ?string
    {
        if (!\is_object($data)) {
            return null;
        }
        $id = method_exists($data, 'getId') ? $data->getId() : ($data->id ?? null);
        if ($id instanceof AbstractUid) {
            return $id->toRfc4122();
        }
        $id = \is_scalar($id) || $id instanceof \Stringable ? (string) $id : '';

        return $id === '' ? null : $id;
    }
}
