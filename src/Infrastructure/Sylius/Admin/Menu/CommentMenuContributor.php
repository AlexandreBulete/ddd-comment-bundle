<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Infrastructure\Sylius\Admin\Menu;

use AlexandreBulete\DddCommentBundle\Application\Query\CountPendingComments\CountPendingCommentsQuery;
use AlexandreBulete\DddCommentBundle\Domain\Model\CommentSettings;
use AlexandreBulete\DddFoundation\Application\Query\QueryBusInterface;
use AlexandreBulete\DddSyliusBundle\Admin\Menu\MenuContributorInterface;
use Knp\Menu\ItemInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

/**
 * "Comments": the moderation queue, with how many wait as a badge, and the
 * settings.
 */
#[AutoconfigureTag('app.menu_contributor', ['priority' => 14])]
final readonly class CommentMenuContributor implements MenuContributorInterface
{
    public function __construct(
        private AuthorizationCheckerInterface $authorization,
        private QueryBusInterface $queryBus,
    ) {}

    public function contribute(ItemInterface $menu): void
    {
        $comments = $this->authorization->isGranted('comment.read');
        $settings = $this->authorization->isGranted('comment.configure');
        if (!$comments && !$settings) {
            return;
        }

        $root = $menu->addChild('comment')
            ->setLabel('comment.menu.root')
            ->setLabelAttribute('icon', 'tabler:message-circle');

        if ($comments) {
            /** @var int $pending */
            $pending = $this->queryBus->ask(new CountPendingCommentsQuery());
            $root->addChild('comment_comments', ['route' => 'comment_admin_comment_index'])
                ->setLabel('comment.menu.comments')
                ->setExtra('badge', $pending);
        }
        if ($settings) {
            $root->addChild('comment_settings', ['route' => 'comment_admin_comment_settings_update', 'routeParameters' => ['id' => CommentSettings::KEY]])
                ->setLabel('comment.menu.settings');
        }
    }
}
