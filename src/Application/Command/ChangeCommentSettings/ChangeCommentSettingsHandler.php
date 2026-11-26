<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Application\Command\ChangeCommentSettings;

use AlexandreBulete\DddCommentBundle\Domain\Model\CommentSettings;
use AlexandreBulete\DddCommentBundle\Domain\Repository\CommentSettingsRepositoryInterface;
use AlexandreBulete\DddCommentBundle\Domain\Service\CommentKindCatalogInterface;
use AlexandreBulete\DddFoundation\Application\Command\AsCommandHandler;
use Psr\Clock\ClockInterface;

#[AsCommandHandler]
final readonly class ChangeCommentSettingsHandler
{
    public function __construct(
        private CommentSettingsRepositoryInterface $settings,
        private CommentKindCatalogInterface $kinds,
        private ClockInterface $clock,
    ) {}

    public function __invoke(ChangeCommentSettingsCommand $command): CommentSettings
    {
        foreach ($command->openKinds as $kind) {
            if (!$this->kinds->has($kind)) {
                throw new \InvalidArgumentException(sprintf('No kind of content "%s" takes comments.', $kind));
            }
        }

        $settings = $this->settings->get();
        $settings->change($command->moderation, $command->openKinds, $command->maxLinks, $command->bannedWords, $this->clock->now());
        $this->settings->save($settings);

        return $settings;
    }
}
