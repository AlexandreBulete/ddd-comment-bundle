<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Infrastructure\Sylius\State\Processor;

use AlexandreBulete\DddCommentBundle\Application\Command\DeleteComment\DeleteCommentCommand;
use AlexandreBulete\DddCommentBundle\Domain\ValueObject\CommentId;
use AlexandreBulete\DddCommentBundle\Infrastructure\Sylius\Resource\CommentResource;
use AlexandreBulete\DddFoundation\Application\Command\CommandBusInterface;
use Sylius\Resource\Context\Context;
use Sylius\Resource\Metadata\Operation;
use Sylius\Resource\State\ProcessorInterface;
use Symfony\Component\Uid\Ulid;
use Webmozart\Assert\Assert;

/**
 * Handles a single comment and a selection alike: Sylius routes both Delete
 * and BulkDelete here.
 */
final readonly class DeleteCommentProcessor implements ProcessorInterface
{
    public function __construct(
        private CommandBusInterface $commandBus,
    ) {}

    public function process(mixed $data, Operation $operation, Context $context): mixed
    {
        foreach (is_array($data) ? $data : [$data] as $resource) {
            Assert::isInstanceOf($resource, CommentResource::class);
            Assert::isInstanceOf($resource->id, Ulid::class);
            $this->commandBus->dispatch(new DeleteCommentCommand(CommentId::fromUlid($resource->id)));
        }

        return null;
    }
}
