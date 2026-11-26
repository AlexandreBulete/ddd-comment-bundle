<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Infrastructure\Sylius\Grid;

use AlexandreBulete\DddCommentBundle\Application\Query\FindComments\FindCommentsQuery;
use AlexandreBulete\DddCommentBundle\Domain\Model\Comment;
use AlexandreBulete\DddCommentBundle\Domain\Repository\CommentRepositoryInterface;
use AlexandreBulete\DddCommentBundle\Infrastructure\Sylius\Resource\CommentResource;
use AlexandreBulete\DddCommentBundle\Infrastructure\Sylius\Resource\CommentResourceFactory;
use AlexandreBulete\DddFoundation\Application\Query\QueryBusInterface;
use AlexandreBulete\DddSyliusBundle\Grid\GridPageResolver;
use Pagerfanta\Adapter\FixedAdapter;
use Pagerfanta\Pagerfanta;
use Pagerfanta\PagerfantaInterface;
use Sylius\Component\Grid\Data\DataProviderInterface;
use Sylius\Component\Grid\Definition\Grid;
use Sylius\Component\Grid\Parameters;

final readonly class CommentGridProvider implements DataProviderInterface
{
    public function __construct(
        private QueryBusInterface $queryBus,
        private CommentResourceFactory $resources,
    ) {}

    /**
     * @return PagerfantaInterface<CommentResource>
     */
    public function getData(Grid $grid, Parameters $parameters): PagerfantaInterface
    {
        /** @var array<string, mixed> $criteria */
        $criteria = $parameters->get('criteria', []);
        /** @var array<string, string> $sorting */
        $sorting = $parameters->get('sorting', $grid->getSorting());

        /** @var CommentRepositoryInterface $models */
        $models = $this->queryBus->ask(new FindCommentsQuery(
            page: GridPageResolver::getCurrentPage($grid, $parameters),
            itemsPerPage: GridPageResolver::getItemsPerPage($grid, $parameters),
            criteria: $criteria,
            withSorting: $sorting,
        ));

        $comments = [];
        foreach ($models as $model) {
            $comments[] = $model;
        }

        return new Pagerfanta(new FixedAdapter($models->count(), $this->resources->fromModels($comments)));
    }
}
