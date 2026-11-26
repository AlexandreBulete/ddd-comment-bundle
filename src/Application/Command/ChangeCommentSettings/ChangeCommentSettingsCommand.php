<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Application\Command\ChangeCommentSettings;

use AlexandreBulete\DddCommentBundle\Domain\Model\CommentSettings;
use AlexandreBulete\DddCommentBundle\Domain\ValueObject\ModerationMode;
use AlexandreBulete\DddFoundation\Application\Authorization\Permission;
use AlexandreBulete\DddFoundation\Application\Command\CommandInterface;

/**
 * Changes the moderation rules.
 *
 * @implements CommandInterface<CommentSettings>
 */
#[Permission('comment.configure')]
final readonly class ChangeCommentSettingsCommand implements CommandInterface
{
    /**
     * @param list<string> $openKinds
     * @param list<string> $bannedWords
     */
    public function __construct(
        public ModerationMode $moderation,
        public array $openKinds,
        public ?int $maxLinks,
        public array $bannedWords,
    ) {}
}
