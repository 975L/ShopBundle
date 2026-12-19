<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ShopBundle\Management;

use c975L\ConfigBundle\Management\AbstractGuidedProjectProvider;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\ShopBundle\Controller\Management\ProductCategoryCrudController;
use c975L\ShopBundle\Controller\Management\ProductCrudController;
use c975L\ShopBundle\Controller\Management\ShopSettingsCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGeneratorInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

// This bundle's guided projects, running the 8000 block GuidedProjectProviderInterface reserves them - the same docblock stating every other bundle's, so a range is read there rather than recopied here. They follow the order a catalog is actually filled: the category classes the products, so it comes first, then the shop's own page, settled before the catalogue it lists, then the product and the item carrying its price, its templates and its translation, then the two things an item can be beyond a parcel, and last the three occasional tasks. Creating a category and creating a product are two projects rather than the one task they feel like: only the opening step of a project carries an url, everything after it walking the screen the user has been sent to, highlighting the button or the field they are meant to use next - one they click themselves, which brings the panel back on that very step (see ConfigBundle's assets/js/guided-project.js)
class ShopGuidedProjectProvider extends AbstractGuidedProjectProvider
{
    protected const string TRANSLATION_DOMAIN = 'shop';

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

    // The projects in the order a catalog is filled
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
        return self::project('shop_category', 8010, $this->roleNeeded(), [
            ['key' => 'open', 'url' => $this->indexUrl(ProductCategoryCrudController::class)],
            ['key' => 'new', 'highlight' => '.action-new'],
            ['key' => 'name', 'highlight' => '#ProductCategory_name'],
            ['key' => 'slug', 'highlight' => '#ProductCategory_slug'],
            // TextEditorField renders a trix editor over the input holding the value, which is the one carrying the field's own id
            ['key' => 'description', 'highlight' => 'trix-editor[input="ProductCategory_description"]'],
            ['key' => 'position', 'highlight' => '#ProductCategory_position'],
            ['key' => 'save', 'highlight' => '.action-saveAndReturn'],
            ['key' => 'empty'],
        ]);
    }

    // The page the shop opens on, set once before the catalogue is filled: its sentence and the blocks under it are the first thing a visitor reads, and the only screen of this bundle editing a single row rather than a list
    private function indexProject(): array
    {
        // Between the category and the product: the shop's own page is what one settles before filling the catalogue it lists
        return self::project('shop_index', 8015, $this->roleNeeded(), [
            // The index action redirects straight to the single row, so the screen this opens on is already the form - no edit step to walk through
            ['key' => 'open', 'url' => $this->indexUrl(ShopSettingsCrudController::class)],
            ['key' => 'intro', 'highlight' => '#ShopSettings_intro'],
            ['key' => 'blocks', 'highlight' => '[data-shop-settings-blocks]'],
            ['key' => 'save', 'highlight' => '.action-saveAndReturn'],
        ]);
    }

    // The product holds what the visitor reads, its items hold what they pay - one sheet without the other sells nothing
    private function productProject(): array
    {
        return self::project('shop_product', 8020, $this->roleNeeded(), [
            ...$this->productSheetSteps(),
            ['key' => 'items', 'highlight' => '[data-shop-product-items]'],
            ['key' => 'item_add', 'highlight' => '[data-shop-product-items] .field-collection-add-button'],
            ['key' => 'price', 'highlight' => '[data-shop-product-items] [data-shop-item-price]'],
            ['key' => 'hidden', 'highlight' => '#Product_hidden'],
            ['key' => 'save', 'highlight' => '.action-saveAndReturn'],
            ...$this->productSocialSteps(),
        ]);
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
                'key' => 'shop_product_social',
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
                'key' => 'shop_product_open',
                'label' => 'label.guided_step_shop_product_open',
                'description' => 'description.guided_step_shop_product_open',
                'narration' => 'narration.guided_step_shop_product_open',
                'url' => $this->indexUrl(ProductCrudController::class),
            ],
            [
                'key' => 'shop_product_new',
                'label' => 'label.guided_step_shop_product_new',
                'description' => 'description.guided_step_shop_product_new',
                'narration' => 'narration.guided_step_shop_product_new',
                'highlight' => '.action-new',
            ],
            [
                'key' => 'shop_product_title',
                'label' => 'label.guided_step_shop_product_title',
                'description' => 'description.guided_step_shop_product_title',
                'narration' => 'narration.guided_step_shop_product_title',
                'highlight' => '#Product_title',
            ],
            [
                'key' => 'shop_product_categories',
                'label' => 'label.guided_step_shop_product_categories',
                'description' => 'description.guided_step_shop_product_categories',
                'narration' => 'narration.guided_step_shop_product_categories',
                // AssociationField is rendered by tom-select, which hides the original select behind the wrapper it inserts right after it
                'highlight' => '#Product_categories + .ts-wrapper',
            ],
            [
                'key' => 'shop_product_description',
                'label' => 'label.guided_step_shop_product_description',
                'description' => 'description.guided_step_shop_product_description',
                'narration' => 'narration.guided_step_shop_product_description',
                'highlight' => 'trix-editor[input="Product_description"]',
            ],
            [
                'key' => 'shop_product_brand',
                'label' => 'label.guided_step_shop_product_brand',
                'description' => 'description.guided_step_shop_product_brand',
                'narration' => 'narration.guided_step_shop_product_brand',
                'highlight' => '#Product_brand',
            ],
            [
                'key' => 'shop_product_language',
                'label' => 'label.guided_step_shop_product_language',
                'description' => 'description.guided_step_shop_product_language',
                'narration' => 'narration.guided_step_shop_product_language',
                // LanguageField is rendered by tom-select like the categories above
                'highlight' => '#Product_language + .ts-wrapper',
            ],
            [
                'key' => 'shop_product_age',
                'label' => 'label.guided_step_shop_product_age',
                'description' => 'description.guided_step_shop_product_age',
                'narration' => 'narration.guided_step_shop_product_age',
                'highlight' => '#Product_age',
            ],
            [
                'key' => 'shop_product_available_at',
                'label' => 'label.guided_step_shop_product_available_at',
                'description' => 'description.guided_step_shop_product_available_at',
                'narration' => 'narration.guided_step_shop_product_available_at',
                'highlight' => '#Product_availableAt',
            ],
            [
                'key' => 'shop_product_report',
                'label' => 'label.guided_step_shop_product_report',
                'description' => 'description.guided_step_shop_product_report',
                'narration' => 'narration.guided_step_shop_product_report',
                'highlight' => '#Product_reportState',
            ],
            [
                'key' => 'shop_product_related_products',
                'label' => 'label.guided_step_shop_product_related_products',
                'description' => 'description.guided_step_shop_product_related_products',
                'narration' => 'narration.guided_step_shop_product_related_products',
                // Rendered by tom-select like the categories above
                'highlight' => '#Product_relatedProducts + .ts-wrapper',
            ],
            [
                'key' => 'shop_product_medias',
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
        // Right after the product it is made from, before its translation
        return self::project('shop_template', 8022, $this->roleNeeded(), [
            ['key' => 'open', 'url' => $this->indexUrl(ProductCrudController::class)],
            ['key' => 'create_template', 'highlight' => '.action-createTemplate'],
            // The copy opens on its edit screen, flagged as a template's, so saving it comes back to the templates' list (see ProductCrudController::templatesEditLink())
            ['key' => 'save', 'highlight' => '.action-saveAndReturn'],
            // The same global action both ways: it reads "templates" on the catalogue and "products" from inside the templates
            ['key' => 'templates', 'highlight' => '.action-templates'],
            ['key' => 'create_product', 'highlight' => '.action-createProduct'],
            ['key' => 'hidden'],
        ]);
    }

    // The same sheet said in another language: the texts alone belong to it, everything else - the price, the stock, the references - being the same everywhere
    private function translateProject(): array
    {
        return self::project('shop_translate', 8025, $this->roleNeeded(), [
            ['key' => 'open', 'url' => $this->indexUrl(ProductCrudController::class)],
            // Only shown where the site declares more than one language, which is what the step's description says
            ['key' => 'action', 'highlight' => '.action-translate'],
            // Posted by ConfigBundle's own tab strip, which is what carries the "?contenu=xx" the language screens are read at
            ['key' => 'tabs', 'highlight' => '[data-content-locales]'],
            ['key' => 'title', 'highlight' => '#Product_title'],
            // The editor itself and not "#Product_description", which is the hidden input trix writes into - nothing a visitor could be shown
            ['key' => 'description', 'highlight' => 'trix-editor[input="Product_description"]'],
            ['key' => 'gift_card_text', 'highlight' => '#Product_giftCardText'],
            // Set by ProductCrudController on the first variant fieldset, none of them being rendered on a product without variants - which is what the step's description says
            ['key' => 'items', 'highlight' => '[data-shop-item-translations]'],
            ['key' => 'save', 'highlight' => '.action-saveAndReturn'],
            ['key' => 'categories'],
        ]);
    }

    // Selling a file rather than a parcel, the one sale where nothing is ever shipped and the delivery is an email
    private function downloadableProject(): array
    {
        return self::project('shop_downloadable', 8030, $this->roleNeeded(), [
            ['key' => 'open', 'url' => $this->indexUrl(ProductCrudController::class)],
            ['key' => 'edit', 'highlight' => '.action-edit'],
            ['key' => 'items', 'highlight' => '[data-shop-product-items]'],
            ['key' => 'file', 'highlight' => '[data-shop-product-items] [data-shop-item-file]'],
            ['key' => 'save', 'highlight' => '.action-saveAndReturn'],
            ['key' => 'delivery'],
        ]);
    }

    // A card is a product like another, except that what it is worth is typed on its item and what it looks like is decided here - PaymentBundle mints the code once the sale goes through
    private function giftCardProject(): array
    {
        return self::project('shop_gift_card', 8040, $this->roleNeeded(), [
            ['key' => 'open', 'url' => $this->indexUrl(ProductCrudController::class)],
            ['key' => 'edit', 'highlight' => '.action-edit'],
            ['key' => 'text', 'highlight' => '#Product_giftCardText'],
            ['key' => 'scratch', 'highlight' => '#Product_giftCardScratch'],
            ['key' => 'value', 'highlight' => '[data-shop-product-items] [data-shop-item-gift-card-value]'],
            ['key' => 'save', 'highlight' => '.action-saveAndReturn'],
            ['key' => 'issued'],
        ]);
    }

    // A catalog being set up says so to whoever lands on it, which is what stands between a rehearsal and a real order
    private function testModeProject(): array
    {
        return self::project('shop_test_mode', 8050, $this->roleNeeded(), [
            ['key' => 'open', 'url' => $this->urlGenerator->generate('management')],
            ['key' => 'enable', 'highlight' => 'form[action$="/shop/test-mode-toggle"] button'],
            ['key' => 'banner'],
            ['key' => 'disable', 'highlight' => 'form[action$="/shop/test-mode-toggle"] button'],
        ]);
    }

    // Moving a catalog to another site, the one task where the export is only half of it - the archive is re-read by ConfigBundle's own import screen
    private function exportProject(): array
    {
        return self::project('shop_export', 8060, $this->roleNeeded(), [
            ['key' => 'open', 'url' => $this->indexUrl(ProductCrudController::class)],
            ['key' => 'select', 'highlight' => '#form-batch-checkbox-all'],
            ['key' => 'run', 'highlight' => '.action-exportSelection'],
            ['key' => 'import'],
        ]);
    }

    // Handing the catalog to Google Merchant Center, the one task whose last gesture happens outside the site - what the shop gives is a url per language, shown on its index screen
    private function merchantFeedProject(): array
    {
        return self::project('shop_merchant_feed', 8065, $this->roleNeeded(), [
            ['key' => 'open', 'url' => $this->indexUrl(ShopSettingsCrudController::class)],
            ['key' => 'urls', 'highlight' => '[data-shop-merchant-feed]'],
            ['key' => 'paste'],
        ]);
    }

    // Taking a product out of the catalogue without losing it, the one task where the gesture that looks like a deletion is not one - and where the gesture that is one lives behind a second screen
    private function trashProject(): array
    {
        return self::project('shop_trash', 8070, $this->roleNeeded(), [
            ['key' => 'open', 'url' => $this->indexUrl(ProductCrudController::class)],
            // ProductCrudController relabels EasyAdmin's own delete to "move to the recycle bin", which is what it does here, and hides it on a product already there
            ['key' => 'delete', 'highlight' => '.action-delete'],
            // The same global action both ways: it reads "recycle bin" on the catalogue and "products" from inside the bin, which is what the step's description says
            ['key' => 'open_bin', 'highlight' => '.action-trash'],
            ['key' => 'restore', 'highlight' => '.action-restore'],
            ['key' => 'delete_permanently', 'highlight' => '.action-deletePermanently'],
            ['key' => 'hidden'],
        ]);
    }

    // The bar every screen these projects walk sets on its own index (see ProductCrudController, ProductCategoryCrudController and ShopSettingsCrudController), so a parcours is never offered to someone its very first step turns away
    private function roleNeeded(): string
    {
        return $this->configService->get('site-role-admin');
    }

    // The listing of a back-office screen, every parameter of the current one dropped
    private function indexUrl(string $controller): string
    {
        return $this->adminUrlGenerator
            ->unsetAll()
            ->setController($controller)
            ->setAction(Action::INDEX)
            ->generateUrl();
    }
}
