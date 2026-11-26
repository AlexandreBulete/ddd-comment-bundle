<?php

declare(strict_types=1);

namespace AlexandreBulete\DddCommentBundle\Infrastructure\Symfony\Form;

use AlexandreBulete\DddCommentBundle\Infrastructure\Symfony\CommentForm;
use AlexandreBulete\DddAntispamBundle\Form\AntispamType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * The public comment form: a name, a text. Its layout belongs to the
 * application; the spam checks read the unmapped `antispam` field
 * (ddd-antispam-bundle).
 */
final class CommentFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, ['label' => 'comment.form.name', 'attr' => ['autocomplete' => 'given-name']])
            ->add('body', TextareaType::class, ['label' => 'comment.form.body', 'attr' => ['rows' => 4]])
            ->add('antispam', AntispamType::class, ['purpose' => CommentForm::PURPOSE]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => CommentFormData::class,
            'translation_domain' => 'messages',
        ]);
    }
}
