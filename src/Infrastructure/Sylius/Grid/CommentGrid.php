<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Infrastructure\Sylius\Grid;

use AlexandreBulete\DddCommentBundle\Domain\ValueObject\CommentStatus;
use AlexandreBulete\DddCommentBundle\Infrastructure\Sylius\Resource\CommentResource;
use AlexandreBulete\DddCommentBundle\Infrastructure\Symfony\Controller\ModerateCommentsAction;
use Sylius\Bundle\GridBundle\Builder\Action\Action;
use Sylius\Bundle\GridBundle\Builder\Action\DeleteAction;
use Sylius\Bundle\GridBundle\Builder\Action\UpdateAction;
use Sylius\Bundle\GridBundle\Builder\ActionGroup\BulkActionGroup;
use Sylius\Bundle\GridBundle\Builder\ActionGroup\ItemActionGroup;
use Sylius\Bundle\GridBundle\Builder\Field\DateTimeField;
use Sylius\Bundle\GridBundle\Builder\Field\StringField;
use Sylius\Bundle\GridBundle\Builder\Field\TwigField;
use Sylius\Bundle\GridBundle\Builder\Filter\SelectFilter;
use Sylius\Bundle\GridBundle\Grid\AbstractGrid;
use Sylius\Bundle\GridBundle\Grid\ResourceAwareGridInterface;
use Sylius\Component\Grid\Builder\GridBuilderInterface;

/**
 * The moderation queue: every comment, newest first, filtered by status;
 * approved, held, marked as spam or deleted one by one or by selection.
 */
class CommentGrid extends AbstractGrid implements ResourceAwareGridInterface
{
    /**
     * @param list<int> $limits
     */
    public function __construct(
        private readonly array $limits,
    ) {}

    public static function getName(): string
    {
        return self::class;
    }

    public function buildGrid(GridBuilderInterface $gridBuilder): void
    {
        $statuses = [];
        foreach (CommentStatus::cases() as $status) {
            $statuses['comment.comment.status_' . $status->value] = $status->value;
        }

        $gridBuilder
            ->setProvider(CommentGridProvider::class)
            ->setLimits($this->limits)
            ->orderBy('postedAt', 'desc')
            ->addFilter(SelectFilter::create('status', $statuses)->setLabel('comment.comment.status'))
            ->addField(DateTimeField::create('postedAt')->setLabel('comment.comment.posted_at')->setSortable(true))
            ->addField(StringField::create('authorName')->setLabel('comment.comment.author_name'))
            ->addField(StringField::create('excerpt')->setLabel('comment.comment.body'))
            ->addField(TwigField::create('targetTitle', '@DddComment/admin/grid/field/target.html.twig')->setLabel('comment.comment.target')->setPath('.'))
            ->addField(TwigField::create('status', '@DddSylius/admin/grid/field/status.html.twig')->setLabel('comment.comment.status')->setPath('adminStatus'))
            ->addField(StringField::create('reasons')->setLabel('comment.comment.reasons'))
            ->addActionGroup(ItemActionGroup::create(UpdateAction::create()->setLabel('comment.comment.moderate'), DeleteAction::create()))
            ->addActionGroup(BulkActionGroup::create(
                self::moderation(ModerateCommentsAction::APPROVE, 'comment.comment.approve', 'tabler:check', 'btn-success'),
                self::moderation(ModerateCommentsAction::HOLD, 'comment.comment.hold', 'tabler:clock-pause', ''),
                self::moderation(ModerateCommentsAction::SPAM, 'comment.comment.mark_as_spam', 'tabler:ban', 'btn-warning'),
                DeleteAction::create(),
            ))
        ;
    }

    public function getResourceClass(): string
    {
        return CommentResource::class;
    }

    private static function moderation(string $decision, string $label, string $icon, string $class): Action
    {
        $action = Action::create($decision, ModerateCommentsAction::BULK_ACTION_TYPE);
        $action->setLabel($label);
        $action->setIcon($icon);
        $action->setOptions(['decision' => $decision, 'class' => $class]);
        \assert($action instanceof Action);

        return $action;
    }
}
