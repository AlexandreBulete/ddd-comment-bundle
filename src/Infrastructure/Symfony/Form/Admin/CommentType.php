<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Infrastructure\Symfony\Form\Admin;

use AlexandreBulete\DddCommentBundle\Domain\ValueObject\CommentStatus;
use AlexandreBulete\DddCommentBundle\Infrastructure\Sylius\Resource\CommentResource;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * The comment as written, read-only; the moderator's decision below.
 */
final class CommentType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $readOnly = ['disabled' => true, 'required' => false];

        $builder
            ->add('targetTitle', TextType::class, ['section' => 'comment', 'label' => 'comment.comment.target'] + $readOnly)
            ->add('authorName', TextType::class, ['section' => 'comment', 'label' => 'comment.comment.author_name'] + $readOnly)
            ->add('body', TextareaType::class, ['section' => 'comment', 'label' => 'comment.comment.body', 'attr' => ['rows' => 8]] + $readOnly)
            ->add('reasons', TextType::class, ['section' => 'moderation', 'label' => 'comment.comment.reasons', 'help' => 'comment.comment.reasons_help'] + $readOnly)
            ->add('status', EnumType::class, [
                'section' => 'moderation',
                'class' => CommentStatus::class,
                'label' => 'comment.comment.status',
                'choice_label' => static fn (CommentStatus $status): string => 'comment.comment.status_' . $status->value,
                'expanded' => true,
            ])
            ->add('threadClosed', CheckboxType::class, [
                'section' => 'moderation',
                'switch' => true,
                'label' => 'comment.comment.thread_closed',
                'help' => 'comment.comment.thread_closed_help',
                'required' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => CommentResource::class,
            'sections' => [
                'comment' => ['label' => 'comment.section.comment'],
                'moderation' => ['label' => 'comment.section.moderation', 'column' => 'side'],
            ],
        ]);
    }
}
