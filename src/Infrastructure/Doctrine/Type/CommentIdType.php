<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Infrastructure\Doctrine\Type;

use AlexandreBulete\DddCommentBundle\Domain\ValueObject\CommentId;
use AlexandreBulete\DddDoctrineBridge\Type\GuidType;

final class CommentIdType extends GuidType
{
    public const string NAME = 'comment_id';

    protected string $name = self::NAME;

    protected string $voClass = CommentId::class;
}
