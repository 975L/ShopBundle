<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ShopBundle\Management;

use c975L\ConfigBundle\Management\MenuProviderInterface;
use c975L\ShopBundle\Controller\Management\ProductCategoryCrudController;
use c975L\ShopBundle\Controller\Management\ProductCrudController;
use c975L\ShopBundle\Controller\Management\ShopSettingsCrudController;

class MenuProvider implements MenuProviderInterface
{
    public function getMenuSection(): array
    {
        return [
            'label' => 'label.shop',
            'translation_domain' => 'shop',
            'icon' => 'fas fa-cart-shopping',
        ];
    }

    public function getMenus(): array
    {
        return [
            'product_category' => [
                'controller' => ProductCategoryCrudController::class,
                'label' => 'label.categories',
                'narration' => 'narration.categories',
                'translation_domain' => 'shop',
                'icon' => 'fas fa-shop',
                'description' => 'label.info_product_category',
            ],
            'product' => [
                'controller' => ProductCrudController::class,
                'label' => 'label.products',
                'narration' => 'narration.products',
                'translation_domain' => 'shop',
                'icon' => 'fas fa-shop',
                'description' => 'label.info_product',
            ],
            'shop_settings' => [
                'controller' => ShopSettingsCrudController::class,
                'label' => 'label.shop_index',
                'narration' => 'narration.shop_index',
                'translation_domain' => 'shop',
                'icon' => 'fas fa-shop',
                'description' => 'label.info_shop_index',
            ],
        ];
    }

    public function getLinks(): array
    {
        return [
            // Fallback description as a translation key, the index using the custom intro, without costing the menu a query
            'shop' => [
                'label' => 'label.shop',
                'narration' => 'narration.shop',
                'name' => 'shop_index',
                'translation_domain' => 'shop',
                'icon' => 'fas fa-store',
                // Opens the site's public page in a new tab (see MenuBuilder::getMenuItems())
                'target' => '_blank',
                'description' => 'label.info_shop_link',
            ],
        ];
    }
}
