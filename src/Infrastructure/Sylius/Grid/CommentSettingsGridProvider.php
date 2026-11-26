<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Infrastructure\Sylius\Grid;

use AlexandreBulete\DddCommentBundle\Application\Query\FindCommentSettings\FindCommentSettingsQuery;
use AlexandreBulete\DddCommentBundle\Domain\Model\CommentSettings;
use AlexandreBulete\DddCommentBundle\Infrastructure\Sylius\Resource\CommentSettingsResource;
use AlexandreBulete\DddFoundation\Application\Query\QueryBusInterface;
use Pagerfanta\Adapter\FixedAdapter;
use Pagerfanta\Pagerfanta;
use Pagerfanta\PagerfantaInterface;
use Sylius\Component\Grid\Data\DataProviderInterface;
use Sylius\Component\Grid\Definition\Grid;
use Sylius\Component\Grid\Parameters;
use Symfony\Contracts\Translation\TranslatorInterface;

final readonly class CommentSettingsGridProvider implements DataProviderInterface
{
    public function __construct(
        private QueryBusInterface $queryBus,
        private TranslatorInterface $translator,
    ) {}

    /**
     * @return PagerfantaInterface<CommentSettingsResource>
     */
    public function getData(Grid $grid, Parameters $parameters): PagerfantaInterface
    {
        /** @var CommentSettings $settings */
        $settings = $this->queryBus->ask(new FindCommentSettingsQuery());
        $resource = CommentSettingsResource::fromModel($settings);
        $resource->moderationLabel = $this->translator->trans((string) $resource->moderationLabel);

        return new Pagerfanta(new FixedAdapter(1, [$resource]));
    }
}
