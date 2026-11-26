<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Application\Query\CountPendingComments;

use AlexandreBulete\DddFoundation\Application\Authorization\Permission;
use AlexandreBulete\DddFoundation\Application\Query\QueryInterface;

/**
 * How many comments wait for a moderator: the menu badge.
 *
 * @implements QueryInterface<int>
 */
#[Permission('comment.read')]
final readonly class CountPendingCommentsQuery implements QueryInterface
{
}
