<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Infrastructure\Sylius\State\Processor;

use AlexandreBulete\DddCommentBundle\Application\Command\ApproveComment\ApproveCommentCommand;
use AlexandreBulete\DddCommentBundle\Application\Command\CloseCommentThread\CloseCommentThreadCommand;
use AlexandreBulete\DddCommentBundle\Application\Command\HoldComment\HoldCommentCommand;
use AlexandreBulete\DddCommentBundle\Application\Command\MarkCommentAsSpam\MarkCommentAsSpamCommand;
use AlexandreBulete\DddCommentBundle\Application\Command\ReopenCommentThread\ReopenCommentThreadCommand;
use AlexandreBulete\DddCommentBundle\Application\Query\FindComment\FindCommentQuery;
use AlexandreBulete\DddCommentBundle\Domain\Model\Comment;
use AlexandreBulete\DddCommentBundle\Domain\ValueObject\CommentId;
use AlexandreBulete\DddCommentBundle\Domain\ValueObject\CommentStatus;
use AlexandreBulete\DddCommentBundle\Infrastructure\Sylius\Resource\CommentResource;
use AlexandreBulete\DddCommentBundle\Infrastructure\Sylius\Resource\CommentResourceFactory;
use AlexandreBulete\DddFoundation\Application\Command\CommandBusInterface;
use AlexandreBulete\DddFoundation\Application\Query\QueryBusInterface;
use Sylius\Resource\Context\Context;
use Sylius\Resource\Metadata\Operation;
use Sylius\Resource\State\ProcessorInterface;
use Symfony\Component\Uid\Ulid;
use Webmozart\Assert\Assert;

/**
 * Only what the moderator changed becomes a command.
 */
final readonly class UpdateCommentProcessor implements ProcessorInterface
{
    public function __construct(
        private CommandBusInterface $commandBus,
        private QueryBusInterface $queryBus,
        private CommentResourceFactory $resources,
    ) {}

    public function process(mixed $data, Operation $operation, Context $context): CommentResource
    {
        Assert::isInstanceOf($data, CommentResource::class);
        Assert::isInstanceOf($data->id, Ulid::class);
        $id = CommentId::fromUlid($data->id);

        /** @var Comment $comment */
        $comment = $this->queryBus->ask(new FindCommentQuery($id));
        if ($data->status !== $comment->status) {
            $this->commandBus->dispatch(match ($data->status) {
                CommentStatus::Approved => new ApproveCommentCommand($id),
                CommentStatus::Pending => new HoldCommentCommand($id),
                CommentStatus::Spam => new MarkCommentAsSpamCommand($id),
            });
        }

        $current = $this->resources->fromModel($comment);
        if ($data->threadClosed !== $current->threadClosed) {
            $this->commandBus->dispatch($data->threadClosed
                ? new CloseCommentThreadCommand($comment->target)
                : new ReopenCommentThreadCommand($comment->target));
        }

        /** @var Comment $comment */
        $comment = $this->queryBus->ask(new FindCommentQuery($id));

        return $this->resources->fromModel($comment);
    }
}
