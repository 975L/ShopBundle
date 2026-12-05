<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ShopBundle\Management;

use c975L\ConfigBundle\Management\GuidedProjectProviderInterface;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\ShopBundle\Controller\Management\ProductCategoryCrudController;
use c975L\ShopBundle\Controller\Management\ProductCrudController;
use c975L\ShopBundle\Controller\Management\ShopSettingsCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGeneratorInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

// This bundle's guided projects, running the 8000 block GuidedProjectProviderInterface reserves them - the same docblock stating every other bundle's, so a range is read there rather than recopied here. They follow the order a catalog is actually filled: the category classes the products, so it comes first, then the shop's own page, settled before the catalogue it lists, then the product and the item carrying its price, its templates and its translation, then the two things an item can be beyond a parcel, and last the three occasional tasks. Creating a category and creating a product are two projects rather than the one task they feel like: only the opening step of a project carries an url, everything after it walking the screen the user has been sent to, highlighting the button or the field they are meant to use next - one they click themselves, which brings the panel back on that very step (see ConfigBundle's assets/js/guided-project.js)
class ShopGuidedProjectProvider implements GuidedProjectProviderInterface
{
    public function __construct(
        private readonly AdminUrlGeneratorInterface $adminUrlGenerator,
        private readonly ConfigServiceInterface $configService,
        // The test mode is flipped from the dashboard's own shortcut, not from a screen of this bundle, so its url comes from the router rather than from EasyAdmin's generator
        private readonly UrlGeneratorInterface $urlGenerator,
        /** @var array<string, class-string> */
        #[Autowire(param: 'kernel.bundles')]
        private readonly array $bundles = [],
    ) {
    }

    public function getGuidedProjects(): array
    {
        return [
            $this->categoryProject(),
            $this->indexProject(),
            $this->productProject(),
            $this->templateProject(),
            $this->translateProject(),
            $this->downloadableProject(),
            $this->giftCardProject(),
            $this->testModeProject(),
            $this->exportProject(),
            $this->merchantFeedProject(),
            $this->trashProject(),
        ];
    }

    // What classes the catalog, and the one thing a shop needs before it holds anything to sell
    private function categoryProject(): array
    {
        return [
            'slug' => 'shop-category',
            'label' => 'label.guided_project_shop_category',
            'description' => 'description.guided_project_shop_category',
            'narration' => 'narration.guided_project_shop_category',
            'translation_domain' => 'shop',
            'order' => 8010,
            'role' => $this->roleNeeded(),
            'steps' => [
                [
                    'label' => 'label.guided_step_shop_category_open',
                    'description' => 'description.guided_step_shop_category_open',
                    'narration' => 'narration.guided_step_shop_category_open',
                    'url' => $this->indexUrl(ProductCategoryCrudController::class),
                ],
                [
                    'label' => 'label.guided_step_shop_category_new',
                    'description' => 'description.guided_step_shop_category_new',
                    'narration' => 'narration.guided_step_shop_category_new',
                    'highlight' => '.action-new',
                ],
                [
                    'label' => 'label.guided_step_shop_category_name',
                    'description' => 'description.guided_step_shop_category_name',
                    'narration' => 'narration.guided_step_shop_category_name',
                    'highlight' => '#ProductCategory_name',
                ],
                [
                    'label' => 'label.guided_step_shop_category_slug',
                    'description' => 'description.guided_step_shop_category_slug',
                    'narration' => 'narration.guided_step_shop_category_slug',
                    'highlight' => '#ProductCategory_slug',
                ],
                [
                    'label' => 'label.guided_step_shop_category_description',
                    'description' => 'description.guided_step_shop_category_description',
                    'narration' => 'narration.guided_step_shop_category_description',
                    // TextEditorField renders a trix editor over the input holding the value, which is the one carrying the field's own id
                    'highlight' => 'trix-editor[input="ProductCategory_description"]',
                ],
                [
                    'label' => 'label.guided_step_shop_category_position',
                    'description' => 'description.guided_step_shop_category_position',
                    'narration' => 'narration.guided_step_shop_category_position',
                    'highlight' => '#ProductCategory_position',
                ],
                [
                    'label' => 'label.guided_step_shop_category_save',
                    'description' => 'description.guided_step_shop_category_save',
                    'narration' => 'narration.guided_step_shop_category_save',
                    'highlight' => '.action-saveAndReturn',
                ],
                [
                    'label' => 'label.guided_step_shop_category_empty',
                    'description' => 'description.guided_step_shop_category_empty',
                    'narration' => 'narration.guided_step_shop_category_empty',
                ],
            ],
        ];
    }

    // The page the shop opens on, set once before the catalogue is filled: its sentence and the blocks under it are the first thing a visitor reads, and the only screen of this bundle editing a single row rather than a list
    private function indexProject(): array
    {
        return [
            'slug' => 'shop-index',
            'label' => 'label.guided_project_shop_index',
            'description' => 'description.guided_project_shop_index',
            'narration' => 'narration.guided_project_shop_index',
            'translation_domain' => 'shop',
            // Between the category and the product: the shop's own page is what one settles before filling the catalogue it lists
            'order' => 8015,
            'role' => $this->roleNeeded(),
            'steps' => [
                [
                    'label' => 'label.guided_step_shop_index_open',
                    'description' => 'description.guided_step_shop_index_open',
                    'narration' => 'narration.guided_step_shop_index_open',
                    // The index action redirects straight to the single row, so the screen this opens on is already the form - no edit step to walk through
                    'url' => $this->indexUrl(ShopSettingsCrudController::class),
                ],
                [
                    'label' => 'label.guided_step_shop_index_intro',
                    'description' => 'description.guided_step_shop_index_intro',
                    'narration' => 'narration.guided_step_shop_index_intro',
                    'highlight' => '#ShopSettings_intro',
                ],
                [
                    'label' => 'label.guided_step_shop_index_blocks',
                    'description' => 'description.guided_step_shop_index_blocks',
                    'narration' => 'narration.guided_step_shop_index_blocks',
                    'highlight' => '[data-shop-settings-blocks]',
                ],
                [
                    'label' => 'label.guided_step_shop_index_save',
                    'description' => 'description.guided_step_shop_index_save',
                    'narration' => 'narration.guided_step_shop_index_save',
                    'highlight' => '.action-saveAndReturn',
                ],
            ],
        ];
    }

    // The product holds what the visitor reads, its items hold what they pay - one sheet without the other sells nothing
    private function productProject(): array
    {
        return [
            'slug' => 'shop-product',
            'label' => 'label.guided_project_shop_product',
            'description' => 'description.guided_project_shop_product',
            'narration' => 'narration.guided_project_shop_product',
            'translation_domain' => 'shop',
            'order' => 8020,
            'role' => $this->roleNeeded(),
            'steps' => [
                ...$this->productSheetSteps(),
                [
                    'label' => 'label.guided_step_shop_product_items',
                    'description' => 'description.guided_step_shop_product_items',
                    'narration' => 'narration.guided_step_shop_product_items',
                    'highlight' => '[data-shop-product-items]',
                ],
                [
                    'label' => 'label.guided_step_shop_product_item_add',
                    'description' => 'description.guided_step_shop_product_item_add',
                    'narration' => 'narration.guided_step_shop_product_item_add',
                    'highlight' => '[data-shop-product-items] .field-collection-add-button',
                ],
                [
                    'label' => 'label.guided_step_shop_product_price',
                    'description' => 'description.guided_step_shop_product_price',
                    'narration' => 'narration.guided_step_shop_product_price',
                    'highlight' => '[data-shop-product-items] [data-shop-item-price]',
                ],
                [
                    'label' => 'label.guided_step_shop_product_hidden',
                    'description' => 'description.guided_step_shop_product_hidden',
                    'narration' => 'narration.guided_step_shop_product_hidden',
                    'highlight' => '#Product_hidden',
                ],
                [
                    'label' => 'label.guided_step_shop_product_save',
                    'description' => 'description.guided_step_shop_product_save',
                    'narration' => 'narration.guided_step_shop_product_save',
                    'highlight' => '.action-saveAndReturn',
                ],
                ...$this->productSocialSteps(),
            ],
        ];
    }

    // Back on the listing the save returned to: the column saying whether a post holds the product, drawn only where SocialBundle is there to publish (see UiBundle's SocialStatusCrudTrait, the column's class being "product-social")
    /** @return list<array<string, string>> */
    private function productSocialSteps(): array
    {
        if (!isset($this->bundles['c975LSocialBundle'])) {
            return [];
        }

        return [
            [
                'label' => 'label.guided_step_shop_product_social',
                'description' => 'description.guided_step_shop_product_social',
                'narration' => 'narration.guided_step_shop_product_social',
                'highlight' => 'th.product-social',
            ],
        ];
    }

    // The steps of productProject() walking the sheet itself, down to its pictures - the items follow there
    private function productSheetSteps(): array
    {
        return [
            [
                'label' => 'label.guided_step_shop_product_open',
                'description' => 'description.guided_step_shop_product_open',
                'narration' => 'narration.guided_step_shop_product_open',
                'url' => $this->indexUrl(ProductCrudController::class),
            ],
            [
                'label' => 'label.guided_step_shop_product_new',
                'description' => 'description.guided_step_shop_product_new',
                'narration' => 'narration.guided_step_shop_product_new',
                'highlight' => '.action-new',
            ],
            [
                'label' => 'label.guided_step_shop_product_title',
                'description' => 'description.guided_step_shop_product_title',
                'narration' => 'narration.guided_step_shop_product_title',
                'highlight' => '#Product_title',
            ],
            [
                'label' => 'label.guided_step_shop_product_categories',
                'description' => 'description.guided_step_shop_product_categories',
                'narration' => 'narration.guided_step_shop_product_categories',
                // AssociationField is rendered by tom-select, which hides the original select behind the wrapper it inserts right after it
                'highlight' => '#Product_categories + .ts-wrapper',
            ],
            [
                'label' => 'label.guided_step_shop_product_description',
                'description' => 'description.guided_step_shop_product_description',
                'narration' => 'narration.guided_step_shop_product_description',
                'highlight' => 'trix-editor[input="Product_description"]',
            ],
            [
                'label' => 'label.guided_step_shop_product_brand',
                'description' => 'description.guided_step_shop_product_brand',
                'narration' => 'narration.guided_step_shop_product_brand',
                'highlight' => '#Product_brand',
            ],
            [
                'label' => 'label.guided_step_shop_product_language',
                'description' => 'description.guided_step_shop_product_language',
                'narration' => 'narration.guided_step_shop_product_language',
                // LanguageField is rendered by tom-select like the categories above
                'highlight' => '#Product_language + .ts-wrapper',
            ],
            [
                'label' => 'label.guided_step_shop_product_age',
                'description' => 'description.guided_step_shop_product_age',
                'narration' => 'narration.guided_step_shop_product_age',
                'highlight' => '#Product_age',
            ],
            [
                'label' => 'label.guided_step_shop_product_available_at',
                'description' => 'description.guided_step_shop_product_available_at',
                'narration' => 'narration.guided_step_shop_product_available_at',
                'highlight' => '#Product_availableAt',
            ],
            [
                'label' => 'label.guided_step_shop_product_report',
                'description' => 'description.guided_step_shop_product_report',
                'narration' => 'narration.guided_step_shop_product_report',
                'highlight' => '#Product_reportState',
            ],
            [
                'label' => 'label.guided_step_shop_product_related_products',
                'description' => 'description.guided_step_shop_product_related_products',
                'narration' => 'narration.guided_step_shop_product_related_products',
                // Rendered by tom-select like the categories above
                'highlight' => '#Product_relatedProducts + .ts-wrapper',
            ],
            [
                'label' => 'label.guided_step_shop_product_medias',
                'description' => 'description.guided_step_shop_product_medias',
                'narration' => 'narration.guided_step_shop_product_medias',
                'highlight' => '[data-shop-product-medias]',
            ],
        ];
    }

    // A product kept as a template, and the new sheets drawn from it: neither is made from "New", which is what makes the gesture worth a project of its own
    private function templateProject(): array
    {
        return [
            'slug' => 'shop-template',
            'label' => 'label.guided_project_shop_template',
            'description' => 'description.guided_project_shop_template',
            'narration' => 'narration.guided_project_shop_template',
            'translation_domain' => 'shop',
            // Right after the product it is made from, before its translation
            'order' => 8022,
            'role' => $this->roleNeeded(),
            'steps' => [
                [
                    'label' => 'label.guided_step_shop_template_open',
                    'description' => 'description.guided_step_shop_template_open',
                    'narration' => 'narration.guided_step_shop_template_open',
                    'url' => $this->indexUrl(ProductCrudController::class),
                ],
                [
                    'label' => 'label.guided_step_shop_template_create_template',
                    'description' => 'description.guided_step_shop_template_create_template',
                    'narration' => 'narration.guided_step_shop_template_create_template',
                    'highlight' => '.action-createTemplate',
                ],
                [
                    'label' => 'label.guided_step_shop_template_save',
                    'description' => 'description.guided_step_shop_template_save',
                    'narration' => 'narration.guided_step_shop_template_save',
                    // The copy opens on its edit screen, flagged as a template's, so saving it comes back to the templates' list (see ProductCrudController::templatesEditLink())
                    'highlight' => '.action-saveAndReturn',
                ],
                [
                    'label' => 'label.guided_step_shop_template_templates',
                    'description' => 'description.guided_step_shop_template_templates',
                    'narration' => 'narration.guided_step_shop_template_templates',
                    // The same global action both ways: it reads "templates" on the catalogue and "products" from inside the templates
                    'highlight' => '.action-templates',
                ],
                [
                    'label' => 'label.guided_step_shop_template_create_product',
                    'description' => 'description.guided_step_shop_template_create_product',
                    'narration' => 'narration.guided_step_shop_template_create_product',
                    'highlight' => '.action-createProduct',
                ],
                [
                    'label' => 'label.guided_step_shop_template_hidden',
                    'description' => 'description.guided_step_shop_template_hidden',
                    'narration' => 'narration.guided_step_shop_template_hidden',
                ],
            ],
        ];
    }

    // The same sheet said in another language: the texts alone belong to it, everything else - the price, the stock, the references - being the same everywhere
    private function translateProject(): array
    {
        return [
            'slug' => 'shop-translate',
            'label' => 'label.guided_project_shop_translate',
            'description' => 'description.guided_project_shop_translate',
            'narration' => 'narration.guided_project_shop_translate',
            'translation_domain' => 'shop',
            'order' => 8025,
            'role' => $this->roleNeeded(),
            'steps' => [
                [
                    'label' => 'label.guided_step_shop_translate_open',
                    'description' => 'description.guided_step_shop_translate_open',
                    'narration' => 'narration.guided_step_shop_translate_open',
                    'url' => $this->indexUrl(ProductCrudController::class),
                ],
                [
                    'label' => 'label.guided_step_shop_translate_action',
                    'description' => 'description.guided_step_shop_translate_action',
                    'narration' => 'narration.guided_step_shop_translate_action',
                    // Only shown where the site declares more than one language, which is what the step's description says
                    'highlight' => '.action-translate',
                ],
                [
                    'label' => 'label.guided_step_shop_translate_tabs',
                    'description' => 'description.guided_step_shop_translate_tabs',
                    'narration' => 'narration.guided_step_shop_translate_tabs',
                    // Posted by ConfigBundle's own tab strip, which is what carries the "?contenu=xx" the language screens are read at
                    'highlight' => '[data-content-locales]',
                ],
                [
                    'label' => 'label.guided_step_shop_translate_title',
                    'description' => 'description.guided_step_shop_translate_title',
                    'narration' => 'narration.guided_step_shop_translate_title',
                    'highlight' => '#Product_title',
                ],
                [
                    'label' => 'label.guided_step_shop_translate_description',
                    'description' => 'description.guided_step_shop_translate_description',
                    'narration' => 'narration.guided_step_shop_translate_description',
                    // The editor itself and not "#Product_description", which is the hidden input trix writes into - nothing a visitor could be shown
                    'highlight' => 'trix-editor[input="Product_description"]',
                ],
                [
                    'label' => 'label.guided_step_shop_translate_gift_card_text',
                    'description' => 'description.guided_step_shop_translate_gift_card_text',
                    'narration' => 'narration.guided_step_shop_translate_gift_card_text',
                    'highlight' => '#Product_giftCardText',
                ],
                [
                    'label' => 'label.guided_step_shop_translate_items',
                    'description' => 'description.guided_step_shop_translate_items',
                    'narration' => 'narration.guided_step_shop_translate_items',
                    // Set by ProductCrudController on the first variant fieldset, none of them being rendered on a product without variants - which is what the step's description says
                    'highlight' => '[data-shop-item-translations]',
                ],
                [
                    'label' => 'label.guided_step_shop_translate_save',
                    'description' => 'description.guided_step_shop_translate_save',
                    'narration' => 'narration.guided_step_shop_translate_save',
                    'highlight' => '.action-saveAndReturn',
                ],
                [
                    'label' => 'label.guided_step_shop_translate_categories',
                    'description' => 'description.guided_step_shop_translate_categories',
                    'narration' => 'narration.guided_step_shop_translate_categories',
                ],
            ],
        ];
    }

    // Selling a file rather than a parcel, the one sale where nothing is ever shipped and the delivery is an email
    private function downloadableProject(): array
    {
        return [
            'slug' => 'shop-downloadable',
            'label' => 'label.guided_project_shop_downloadable',
            'description' => 'description.guided_project_shop_downloadable',
            'narration' => 'narration.guided_project_shop_downloadable',
            'translation_domain' => 'shop',
            'order' => 8030,
            'role' => $this->roleNeeded(),
            'steps' => [
                [
                    'label' => 'label.guided_step_shop_downloadable_open',
                    'description' => 'description.guided_step_shop_downloadable_open',
                    'narration' => 'narration.guided_step_shop_downloadable_open',
                    'url' => $this->indexUrl(ProductCrudController::class),
                ],
                [
                    'label' => 'label.guided_step_shop_downloadable_edit',
                    'description' => 'description.guided_step_shop_downloadable_edit',
                    'narration' => 'narration.guided_step_shop_downloadable_edit',
                    'highlight' => '.action-edit',
                ],
                [
                    'label' => 'label.guided_step_shop_downloadable_items',
                    'description' => 'description.guided_step_shop_downloadable_items',
                    'narration' => 'narration.guided_step_shop_downloadable_items',
                    'highlight' => '[data-shop-product-items]',
                ],
                [
                    'label' => 'label.guided_step_shop_downloadable_file',
                    'description' => 'description.guided_step_shop_downloadable_file',
                    'narration' => 'narration.guided_step_shop_downloadable_file',
                    'highlight' => '[data-shop-product-items] [data-shop-item-file]',
                ],
                [
                    'label' => 'label.guided_step_shop_downloadable_save',
                    'description' => 'description.guided_step_shop_downloadable_save',
                    'narration' => 'narration.guided_step_shop_downloadable_save',
                    'highlight' => '.action-saveAndReturn',
                ],
                [
                    'label' => 'label.guided_step_shop_downloadable_delivery',
                    'description' => 'description.guided_step_shop_downloadable_delivery',
                    'narration' => 'narration.guided_step_shop_downloadable_delivery',
                ],
            ],
        ];
    }

    // A card is a product like another, except that what it is worth is typed on its item and what it looks like is decided here - PaymentBundle mints the code once the sale goes through
    private function giftCardProject(): array
    {
        return [
            'slug' => 'shop-gift-card',
            'label' => 'label.guided_project_shop_gift_card',
            'description' => 'description.guided_project_shop_gift_card',
            'narration' => 'narration.guided_project_shop_gift_card',
            'translation_domain' => 'shop',
            'order' => 8040,
            'role' => $this->roleNeeded(),
            'steps' => [
                [
                    'label' => 'label.guided_step_shop_gift_card_open',
                    'description' => 'description.guided_step_shop_gift_card_open',
                    'narration' => 'narration.guided_step_shop_gift_card_open',
                    'url' => $this->indexUrl(ProductCrudController::class),
                ],
                [
                    'label' => 'label.guided_step_shop_gift_card_edit',
                    'description' => 'description.guided_step_shop_gift_card_edit',
                    'narration' => 'narration.guided_step_shop_gift_card_edit',
                    'highlight' => '.action-edit',
                ],
                [
                    'label' => 'label.guided_step_shop_gift_card_text',
                    'description' => 'description.guided_step_shop_gift_card_text',
                    'narration' => 'narration.guided_step_shop_gift_card_text',
                    'highlight' => '#Product_giftCardText',
                ],
                [
                    'label' => 'label.guided_step_shop_gift_card_scratch',
                    'description' => 'description.guided_step_shop_gift_card_scratch',
                    'narration' => 'narration.guided_step_shop_gift_card_scratch',
                    'highlight' => '#Product_giftCardScratch',
                ],
                [
                    'label' => 'label.guided_step_shop_gift_card_value',
                    'description' => 'description.guided_step_shop_gift_card_value',
                    'narration' => 'narration.guided_step_shop_gift_card_value',
                    'highlight' => '[data-shop-product-items] [data-shop-item-gift-card-value]',
                ],
                [
                    'label' => 'label.guided_step_shop_gift_card_save',
                    'description' => 'description.guided_step_shop_gift_card_save',
                    'narration' => 'narration.guided_step_shop_gift_card_save',
                    'highlight' => '.action-saveAndReturn',
                ],
                [
                    'label' => 'label.guided_step_shop_gift_card_issued',
                    'description' => 'description.guided_step_shop_gift_card_issued',
                    'narration' => 'narration.guided_step_shop_gift_card_issued',
                ],
            ],
        ];
    }

    // A catalog being set up says so to whoever lands on it, which is what stands between a rehearsal and a real order
    private function testModeProject(): array
    {
        return [
            'slug' => 'shop-test-mode',
            'label' => 'label.guided_project_shop_test_mode',
            'description' => 'description.guided_project_shop_test_mode',
            'narration' => 'narration.guided_project_shop_test_mode',
            'translation_domain' => 'shop',
            'order' => 8050,
            'role' => $this->roleNeeded(),
            'steps' => [
                [
                    'label' => 'label.guided_step_shop_test_mode_open',
                    'description' => 'description.guided_step_shop_test_mode_open',
                    'narration' => 'narration.guided_step_shop_test_mode_open',
                    'url' => $this->urlGenerator->generate('management'),
                ],
                [
                    'label' => 'label.guided_step_shop_test_mode_enable',
                    'description' => 'description.guided_step_shop_test_mode_enable',
                    'narration' => 'narration.guided_step_shop_test_mode_enable',
                    'highlight' => 'form[action$="/shop/test-mode-toggle"] button',
                ],
                [
                    'label' => 'label.guided_step_shop_test_mode_banner',
                    'description' => 'description.guided_step_shop_test_mode_banner',
                    'narration' => 'narration.guided_step_shop_test_mode_banner',
                ],
                [
                    'label' => 'label.guided_step_shop_test_mode_disable',
                    'description' => 'description.guided_step_shop_test_mode_disable',
                    'narration' => 'narration.guided_step_shop_test_mode_disable',
                    'highlight' => 'form[action$="/shop/test-mode-toggle"] button',
                ],
            ],
        ];
    }

    // Moving a catalog to another site, the one task where the export is only half of it - the archive is re-read by ConfigBundle's own import screen
    private function exportProject(): array
    {
        return [
            'slug' => 'shop-export',
            'label' => 'label.guided_project_shop_export',
            'description' => 'description.guided_project_shop_export',
            'narration' => 'narration.guided_project_shop_export',
            'translation_domain' => 'shop',
            'order' => 8060,
            'role' => $this->roleNeeded(),
            'steps' => [
                [
                    'label' => 'label.guided_step_shop_export_open',
                    'description' => 'description.guided_step_shop_export_open',
                    'narration' => 'narration.guided_step_shop_export_open',
                    'url' => $this->indexUrl(ProductCrudController::class),
                ],
                [
                    'label' => 'label.guided_step_shop_export_select',
                    'description' => 'description.guided_step_shop_export_select',
                    'narration' => 'narration.guided_step_shop_export_select',
                    'highlight' => '#form-batch-checkbox-all',
                ],
                [
                    'label' => 'label.guided_step_shop_export_run',
                    'description' => 'description.guided_step_shop_export_run',
                    'narration' => 'narration.guided_step_shop_export_run',
                    'highlight' => '.action-exportSelection',
                ],
                [
                    'label' => 'label.guided_step_shop_export_import',
                    'description' => 'description.guided_step_shop_export_import',
                    'narration' => 'narration.guided_step_shop_export_import',
                ],
            ],
        ];
    }

    // Handing the catalog to Google Merchant Center, the one task whose last gesture happens outside the site - what the shop gives is a url per language, shown on its index screen
    private function merchantFeedProject(): array
    {
        return [
            'slug' => 'shop-merchant-feed',
            'label' => 'label.guided_project_shop_merchant_feed',
            'description' => 'description.guided_project_shop_merchant_feed',
            'narration' => 'narration.guided_project_shop_merchant_feed',
            'translation_domain' => 'shop',
            'order' => 8065,
            'role' => $this->roleNeeded(),
            'steps' => [
                [
                    'label' => 'label.guided_step_shop_merchant_feed_open',
                    'description' => 'description.guided_step_shop_merchant_feed_open',
                    'narration' => 'narration.guided_step_shop_merchant_feed_open',
                    'url' => $this->indexUrl(ShopSettingsCrudController::class),
                ],
                [
                    'label' => 'label.guided_step_shop_merchant_feed_urls',
                    'description' => 'description.guided_step_shop_merchant_feed_urls',
                    'narration' => 'narration.guided_step_shop_merchant_feed_urls',
                    'highlight' => '[data-shop-merchant-feed]',
                ],
                [
                    'label' => 'label.guided_step_shop_merchant_feed_paste',
                    'description' => 'description.guided_step_shop_merchant_feed_paste',
                    'narration' => 'narration.guided_step_shop_merchant_feed_paste',
                ],
            ],
        ];
    }

    // Taking a product out of the catalogue without losing it, the one task where the gesture that looks like a deletion is not one - and where the gesture that is one lives behind a second screen
    private function trashProject(): array
    {
        return [
            'slug' => 'shop-trash',
            'label' => 'label.guided_project_shop_trash',
            'description' => 'description.guided_project_shop_trash',
            'narration' => 'narration.guided_project_shop_trash',
            'translation_domain' => 'shop',
            'order' => 8070,
            'role' => $this->roleNeeded(),
            'steps' => [
                [
                    'label' => 'label.guided_step_shop_trash_open',
                    'description' => 'description.guided_step_shop_trash_open',
                    'narration' => 'narration.guided_step_shop_trash_open',
                    'url' => $this->indexUrl(ProductCrudController::class),
                ],
                [
                    'label' => 'label.guided_step_shop_trash_delete',
                    'description' => 'description.guided_step_shop_trash_delete',
                    'narration' => 'narration.guided_step_shop_trash_delete',
                    // ProductCrudController relabels EasyAdmin's own delete to "move to the recycle bin", which is what it does here, and hides it on a product already there
                    'highlight' => '.action-delete',
                ],
                [
                    'label' => 'label.guided_step_shop_trash_open_bin',
                    'description' => 'description.guided_step_shop_trash_open_bin',
                    'narration' => 'narration.guided_step_shop_trash_open_bin',
                    // The same global action both ways: it reads "recycle bin" on the catalogue and "products" from inside the bin, which is what the step's description says
                    'highlight' => '.action-trash',
                ],
                [
                    'label' => 'label.guided_step_shop_trash_restore',
                    'description' => 'description.guided_step_shop_trash_restore',
                    'narration' => 'narration.guided_step_shop_trash_restore',
                    'highlight' => '.action-restore',
                ],
                [
                    'label' => 'label.guided_step_shop_trash_delete_permanently',
                    'description' => 'description.guided_step_shop_trash_delete_permanently',
                    'narration' => 'narration.guided_step_shop_trash_delete_permanently',
                    'highlight' => '.action-deletePermanently',
                ],
                [
                    'label' => 'label.guided_step_shop_trash_hidden',
                    'description' => 'description.guided_step_shop_trash_hidden',
                    'narration' => 'narration.guided_step_shop_trash_hidden',
                ],
            ],
        ];
    }

    // The bar every screen these projects walk sets on its own index (see ProductCrudController, ProductCategoryCrudController and ShopSettingsCrudController), so a parcours is never offered to someone its very first step turns away
    private function roleNeeded(): string
    {
        return $this->configService->get('site-role-admin');
    }

    private function indexUrl(string $controller): string
    {
        return $this->adminUrlGenerator
            ->unsetAll()
            ->setController($controller)
            ->setAction(Action::INDEX)
            ->generateUrl();
    }
}
