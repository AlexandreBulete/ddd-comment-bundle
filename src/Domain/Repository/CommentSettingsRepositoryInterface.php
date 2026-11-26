<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Domain\Repository;

use AlexandreBulete\DddCommentBundle\Domain\Model\CommentSettings;

interface CommentSettingsRepositoryInterface
{
    /**
     * The saved settings, or the defaults when none were saved.
     */
    public function get(): CommentSettings;

    public function save(CommentSettings $settings): void;
}
