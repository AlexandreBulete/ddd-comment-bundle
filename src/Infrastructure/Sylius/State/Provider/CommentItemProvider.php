<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Infrastructure\Sylius\State\Provider;

use AlexandreBulete\DddCommentBundle\Application\Query\FindComment\FindCommentQuery;
use AlexandreBulete\DddCommentBundle\Domain\Model\Comment;
use AlexandreBulete\DddCommentBundle\Domain\ValueObject\CommentId;
use AlexandreBulete\DddCommentBundle\Infrastructure\Sylius\Resource\CommentResource;
use AlexandreBulete\DddCommentBundle\Infrastructure\Sylius\Resource\CommentResourceFactory;
use AlexandreBulete\DddFoundation\Application\Query\QueryBusInterface;
use Sylius\Resource\Context\Context;
use Sylius\Resource\Context\Option\RequestOption;
use Sylius\Resource\Metadata\Operation;
use Sylius\Resource\State\ProviderInterface;

final readonly class CommentItemProvider implements ProviderInterface
{
    public function __construct(
        private QueryBusInterface $queryBus,
        private CommentResourceFactory $resources,
    ) {}

    public function provide(Operation $operation, Context $context): ?CommentResource
    {
        $id = $context->get(RequestOption::class)?->request()->attributes->getString('id');
        if ($id === null || $id === '') {
            return null;
        }

        /** @var Comment $comment */
        $comment = $this->queryBus->ask(new FindCommentQuery(CommentId::fromString($id)));

        return $this->resources->fromModel($comment);
    }
}
