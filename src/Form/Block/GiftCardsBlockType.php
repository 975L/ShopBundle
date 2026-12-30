<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ShopBundle\Form\Block;

use c975L\UiBundle\Form\Block\AbstractBlockType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;

// Gift cards sold, one visual per product with amounts as items, without category or random draw
class GiftCardsBlockType extends AbstractBlockType
{
    protected const string TRANSLATION_DOMAIN = 'shop';

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class, [
                'label' => 'label.block_title',
                'required' => false,
            ])
            ->add('max', IntegerType::class, [
                'label' => 'label.block_max_gift_cards',
                'required' => false,
                'attr' => ['min' => 1],
            ])
        ;
    }
}
