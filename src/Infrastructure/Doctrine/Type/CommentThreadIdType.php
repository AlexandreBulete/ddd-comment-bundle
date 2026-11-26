<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Infrastructure\Doctrine\Type;

use AlexandreBulete\DddCommentBundle\Domain\ValueObject\CommentThreadId;
use AlexandreBulete\DddDoctrineBridge\Type\GuidType;

final class CommentThreadIdType extends GuidType
{
    public const string NAME = 'comment_thread_id';

    protected string $name = self::NAME;

    protected string $voClass = CommentThreadId::class;
}
