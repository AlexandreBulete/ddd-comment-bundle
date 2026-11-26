<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Infrastructure\Sylius\State\Processor;

use AlexandreBulete\DddCommentBundle\Application\Command\ChangeCommentSettings\ChangeCommentSettingsCommand;
use AlexandreBulete\DddCommentBundle\Domain\Model\CommentSettings;
use AlexandreBulete\DddCommentBundle\Infrastructure\Sylius\Resource\CommentSettingsResource;
use AlexandreBulete\DddFoundation\Application\Command\CommandBusInterface;
use Sylius\Resource\Context\Context;
use Sylius\Resource\Metadata\Operation;
use Sylius\Resource\State\ProcessorInterface;
use Webmozart\Assert\Assert;

final readonly class UpdateCommentSettingsProcessor implements ProcessorInterface
{
    public function __construct(
        private CommandBusInterface $commandBus,
    ) {}

    public function process(mixed $data, Operation $operation, Context $context): CommentSettingsResource
    {
        Assert::isInstanceOf($data, CommentSettingsResource::class);

        /** @var CommentSettings $settings */
        $settings = $this->commandBus->dispatch(new ChangeCommentSettingsCommand(
            $data->moderation,
            $data->openKinds,
            $data->maxLinks,
            $data->bannedWordList(),
        ));

        return CommentSettingsResource::fromModel($settings);
    }
}
