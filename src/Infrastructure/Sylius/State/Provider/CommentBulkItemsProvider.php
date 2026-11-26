<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Infrastructure\Sylius\State\Provider;

use AlexandreBulete\DddCommentBundle\Application\Query\FindComment\FindCommentQuery;
use AlexandreBulete\DddCommentBundle\Domain\Model\Comment;
use AlexandreBulete\DddCommentBundle\Domain\ValueObject\CommentId;
use AlexandreBulete\DddCommentBundle\Infrastructure\Sylius\Resource\CommentResource;
use AlexandreBulete\DddFoundation\Application\Query\QueryBusInterface;
use Sylius\Resource\Context\Context;
use Sylius\Resource\Context\Option\RequestOption;
use Sylius\Resource\Metadata\Operation;
use Sylius\Resource\State\ProviderInterface;

/**
 * The comments ticked in the grid, for a bulk delete. Only the ids matter.
 */
final readonly class CommentBulkItemsProvider implements ProviderInterface
{
    public function __construct(
        private QueryBusInterface $queryBus,
    ) {}

    /**
     * @return list<CommentResource>
     */
    public function provide(Operation $operation, Context $context): array
    {
        /** @var list<string> $ids */
        $ids = $context->get(RequestOption::class)?->request()->request->all('ids') ?? [];

        $resources = [];
        foreach ($ids as $id) {
            /** @var Comment $comment */
            $comment = $this->queryBus->ask(new FindCommentQuery(CommentId::fromString($id)));
            $resources[] = new CommentResource(id: $comment->id->value());
        }

        return $resources;
    }
}
