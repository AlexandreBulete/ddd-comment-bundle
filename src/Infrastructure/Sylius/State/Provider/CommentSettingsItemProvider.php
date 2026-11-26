<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Infrastructure\Sylius\State\Provider;

use AlexandreBulete\DddCommentBundle\Application\Query\FindCommentSettings\FindCommentSettingsQuery;
use AlexandreBulete\DddCommentBundle\Domain\Model\CommentSettings;
use AlexandreBulete\DddCommentBundle\Infrastructure\Sylius\Resource\CommentSettingsResource;
use AlexandreBulete\DddFoundation\Application\Query\QueryBusInterface;
use Sylius\Resource\Context\Context;
use Sylius\Resource\Metadata\Operation;
use Sylius\Resource\State\ProviderInterface;

/**
 * Whatever the id in the URL: there is one set of settings.
 */
final readonly class CommentSettingsItemProvider implements ProviderInterface
{
    public function __construct(
        private QueryBusInterface $queryBus,
    ) {}

    public function provide(Operation $operation, Context $context): CommentSettingsResource
    {
        /** @var CommentSettings $settings */
        $settings = $this->queryBus->ask(new FindCommentSettingsQuery());

        return CommentSettingsResource::fromModel($settings);
    }
}
