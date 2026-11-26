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
            ->add('targetTitle', TextType::class, ['label' => 'comment.comment.target'] + $readOnly)
            ->add('authorName', TextType::class, ['label' => 'comment.comment.author_name'] + $readOnly)
            ->add('body', TextareaType::class, ['label' => 'comment.comment.body', 'attr' => ['rows' => 8]] + $readOnly)
            ->add('reasons', TextType::class, ['label' => 'comment.comment.reasons', 'help' => 'comment.comment.reasons_help'] + $readOnly)
            ->add('status', EnumType::class, [
                'class' => CommentStatus::class,
                'label' => 'comment.comment.status',
                'choice_label' => static fn (CommentStatus $status): string => 'comment.comment.status_' . $status->value,
                'expanded' => true,
            ])
            ->add('threadClosed', CheckboxType::class, [
                'label' => 'comment.comment.thread_closed',
                'help' => 'comment.comment.thread_closed_help',
                'required' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => CommentResource::class]);
    }
}
