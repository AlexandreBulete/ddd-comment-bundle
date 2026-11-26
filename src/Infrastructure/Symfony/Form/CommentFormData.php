<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Infrastructure\Symfony\Form;

use AlexandreBulete\DddCommentBundle\Domain\Model\Comment;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * The public form, as typed.
 */
final class CommentFormData
{
    #[Assert\NotBlank(message: 'comment.form.name_blank')]
    #[Assert\Length(max: Comment::NAME_MAX_LENGTH)]
    public ?string $name = null;

    #[Assert\NotBlank(message: 'comment.form.body_blank')]
    #[Assert\Length(min: 2, max: Comment::BODY_MAX_LENGTH)]
    public ?string $body = null;
}
