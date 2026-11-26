<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Infrastructure\Symfony\Form\Admin;

use AlexandreBulete\DddCommentBundle\Domain\ValueObject\ModerationMode;
use AlexandreBulete\DddCommentBundle\Infrastructure\Sylius\Resource\CommentSettingsResource;
use AlexandreBulete\DddCommentBundle\Infrastructure\Target\CommentTargets;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class CommentSettingsType extends AbstractType
{
    public function __construct(
        private readonly CommentTargets $targets,
    ) {}

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('moderation', EnumType::class, [
                'class' => ModerationMode::class,
                'label' => 'comment.settings.moderation',
                'choice_label' => static fn (ModerationMode $mode): string => 'comment.settings.moderation_' . $mode->value,
                'expanded' => true,
                'help' => 'comment.settings.moderation_help',
            ])
            ->add('openKinds', ChoiceType::class, [
                'label' => 'comment.settings.open_kinds',
                'choices' => $this->targets->choices(),
                'multiple' => true,
                'expanded' => true,
                'required' => false,
                'help' => 'comment.settings.open_kinds_help',
            ])
            ->add('maxLinks', IntegerType::class, [
                'label' => 'comment.settings.max_links',
                'required' => false,
                'attr' => ['min' => 0, 'max' => 100],
                'help' => 'comment.settings.max_links_help',
            ])
            ->add('bannedWords', TextareaType::class, [
                'label' => 'comment.settings.banned_words',
                'required' => false,
                'attr' => ['rows' => 8],
                'help' => 'comment.settings.banned_words_help',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => CommentSettingsResource::class]);
    }
}
