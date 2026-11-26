<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Application\Query\FindCommentSettings;

use AlexandreBulete\DddCommentBundle\Domain\Model\CommentSettings;
use AlexandreBulete\DddFoundation\Application\Authorization\Permission;
use AlexandreBulete\DddFoundation\Application\Query\QueryInterface;

/**
 * @implements QueryInterface<CommentSettings>
 */
#[Permission('comment.configure')]
final readonly class FindCommentSettingsQuery implements QueryInterface
{
}
