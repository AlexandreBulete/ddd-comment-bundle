<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Application\Query\FindCommentSettings;

use AlexandreBulete\DddCommentBundle\Domain\Model\CommentSettings;
use AlexandreBulete\DddCommentBundle\Domain\Repository\CommentSettingsRepositoryInterface;
use AlexandreBulete\DddFoundation\Application\Query\AsQueryHandler;

#[AsQueryHandler]
final readonly class FindCommentSettingsHandler
{
    public function __construct(
        private CommentSettingsRepositoryInterface $settings,
    ) {}

    public function __invoke(FindCommentSettingsQuery $query): CommentSettings
    {
        return $this->settings->get();
    }
}
