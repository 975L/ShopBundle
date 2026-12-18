<?php

/*
 * (c) 2025: 975L <contact@975l.com>
 * (c) 2025: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ShopBundle\Controller\Management;

use c975L\ConfigBundle\Controller\Management\Trait\TrashBatchDeleteTrait;
use c975L\ConfigBundle\Management\ContentLocaleScreen;
use c975L\ConfigBundle\Management\EasyAdminActionHelper;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\ConfigBundle\Service\Export\ContentExporter;
use c975L\ConfigBundle\Service\Export\ExportFormat;
use c975L\ConfigBundle\Service\Export\TableExporter;
use c975L\ShopBundle\Entity\Product;
use c975L\ShopBundle\Entity\ProductItem;
use c975L\ShopBundle\Form\ProductItemType;
use c975L\ShopBundle\Form\ProductMediaType;
use c975L\ShopBundle\Management\ProductDuplicator;
use c975L\ShopBundle\Management\ProductExportProvider;
use c975L\ShopBundle\Management\ProductImportProvider;
use c975L\ShopBundle\Management\ShopBlockOwnerResolver;
use c975L\ShopBundle\Repository\ProductRepository;
use c975L\ShopBundle\Service\ProductSocialContentSource;
use c975L\ShopBundle\Service\ProductTrash;
use c975L\ShopBundle\Service\ProductUpdater;
use c975L\ShopBundle\Service\ShopBlockCacheInvalidator;
use c975L\ShopBundle\Service\ShopFavoriteItemProvider;
use c975L\ShopBundle\Service\ShopTranslator;
use c975L\UiBundle\Contract\SocialContentStatusProviderInterface;
use c975L\UiBundle\Controller\Management\Trait\SocialStatusCrudTrait;
use c975L\UiBundle\Field\ReportStateField;
use c975L\UiBundle\Form\BlockType;
use c975L\UiBundle\Service\BlockMoveRowAttrBuilder;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Query;
use Doctrine\ORM\QueryBuilder;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Collection\FieldCollection;
use EasyCorp\Bundle\EasyAdminBundle\Collection\FilterCollection;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\ActionGroup;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Config\KeyValueStore;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Field\FieldInterface;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Provider\AdminContextProviderInterface;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Dto\BatchActionDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\SearchDto;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\CollectionField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\LanguageField;
use EasyCorp\Bundle\EasyAdminBundle\Field\SlugField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextEditorField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGeneratorInterface;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Intl\Locales;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\Translation\TranslatableMessage;
use Symfony\Contracts\Translation\TranslatorInterface;

use function Symfony\Component\Translation\t;

class ProductCrudController extends AbstractCrudController
{
    // Overrides batchDelete(): from the bin, the admin role checked before the first row and a single message for the whole selection
    use TrashBatchDeleteTrait;

    use SocialStatusCrudTrait;

    private const string TABLE = 'shop_product';

    // The row actions are links like every other one of the index, so their token rides in the url rather than in a form - a GET an <img> on a third-party page would otherwise fire on a logged-in admin (same pattern as SiteBundle's own trash actions)
    public const string DUPLICATE_CSRF_TOKEN = 'shop_product_duplicate';
    public const string RESTORE_CSRF_TOKEN = 'shop_product_restore';
    public const string DELETE_PERMANENTLY_CSRF_TOKEN = 'shop_product_delete_permanently';

    public function __construct(
        private readonly AdminContextProviderInterface $adminContextProvider,
        private readonly AdminUrlGeneratorInterface $adminUrlGenerator,
        private readonly BlockMoveRowAttrBuilder $blockMoveRowAttrBuilder,
        private readonly ConfigServiceInterface $configService,
        private readonly Connection $connection,
        private readonly ContentExporter $contentExporter,
        private readonly ContentLocaleScreen $contentLocaleScreen,
        private readonly CsrfTokenManagerInterface $csrfTokenManager,
        private readonly ProductExportProvider $productExportProvider,
        private readonly ProductUpdater $productUpdater,
        private readonly ProductTrash $productTrash,
        private readonly RequestStack $requestStack,
        private readonly ShopTranslator $shopTranslator,
        private readonly TableExporter $tableExporter,
        private readonly TranslatorInterface $translator,
        private readonly ?SocialContentStatusProviderInterface $socialStatuses = null,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return Product::class;
    }

    // The type SocialBundle files the products under (see UiBundle's SocialStatusCrudTrait)
    private function socialSourceType(): string
    {
        return ProductSocialContentSource::SOURCE_TYPE;
    }

    // The domain the social column's keys are shipped in
    private function socialTranslationDomain(): string
    {
        return 'shop';
    }

    // Never on the trash nor the templates, which no post can hold
    private function socialStatusColumnShown(): bool
    {
        return !$this->isTrash() && !$this->isTemplates();
    }

    // Only what the shop lists (see ProductRepository::available()), a hidden or scheduled product being left without a badge
    private function socialStatusRowShown(object $entity): bool
    {
        return $entity instanceof Product && !$entity->isHidden() && (null === $entity->getAvailableAt() || $entity->getAvailableAt() < new \DateTimeImmutable());
    }

    public function configureFields(string $pageName): iterable
    {
        // The very same edit screen, opened on another language: what that language says of this row, and nothing else. A price, a stock, a slug and a reference are the same in every language and are written on the screen the row was written on (see ContentLocaleScreen)
        $contentLocale = Crud::PAGE_EDIT === $pageName ? $this->contentLocale() : null;
        if (null !== $contentLocale) {
            return $this->translationFields($contentLocale);
        }

        $entity = $this->adminContextProvider->getContext()?->getEntity()?->getInstance();

        return [
            ...$this->mainFields($entity),
            ...$this->giftCardFields(),
            ...$this->collectionFields($entity),

            // Dates
            DateTimeField::new('creation')
                ->setLabel(t('label.creation', [], 'shop'))
                ->hideOnIndex()
                ->setFormTypeOption('disabled', 'disabled'),
            DateTimeField::new('modification')
                ->setLabel(t('label.modification', [], 'shop'))
                ->hideOnIndex()
                ->setFormTypeOption('disabled', 'disabled'),
        ];
    }

    // The "hidden" switch, taken off where it would say nothing
    private function hiddenField(mixed $entity): BooleanField
    {
        // Trashed products and templates are hidden by definition (see Product::setIsDeleted() and Product::setTemplate()), so the column would hold "yes" for every row of those views - taken off rather than left there saying nothing, and off a template's form, where it would change nothing
        $hiddenField = BooleanField::new('hidden')
            ->setLabel(t('label.hidden', [], 'shop'))
            ->setHelp(t('text.hidden', [], 'shop'));
        if ($this->isTrash() || $this->isTemplates()) {
            $hiddenField->hideOnIndex();
        }
        if ($entity instanceof Product && $entity->isTemplate()) {
            $hiddenField->hideOnForm();
        }

        return $hiddenField;
    }

    // What the product says of itself, from its title to the products sold with it
    private function mainFields(mixed $entity): array
    {
        return [
            IdField::new('id')
                ->setFormTypeOption('disabled', 'disabled'),
            TextField::new('title')
                ->setLabel(t('label.title', [], 'shop')),
            $this->hiddenField($entity),
            SlugField::new('slug')
                ->setLabel(t('label.slug', [], 'shop'))
                ->setTargetFieldName('title')
                ->hideOnIndex(),
            AssociationField::new('categories')
                ->setLabel(t('label.categories', [], 'shop'))
                ->setRequired(false)
                ->setQueryBuilder(
                    fn ($queryBuilder) => $queryBuilder->orderBy('entity.name', \SortDirection::Ascending)
                ),
            IntegerField::new('position')
                ->setLabel(t('label.position', [], 'shop'))
                ->setRequired(false),
            TextEditorField::new('description')
                ->setLabel(t('label.description', [], 'shop'))
                ->hideOnIndex(),
            TextField::new('brand')
                ->setLabel(t('label.brand', [], 'shop'))
                ->setHelp(t('label.brand_help', [], 'shop'))
                ->setRequired(false)
                ->hideOnIndex(),
            LanguageField::new('language')
                ->setLabel(t('label.language', [], 'shop'))
                ->setHelp(t('label.language_help', [], 'shop'))
                ->setRequired(false)
                ->hideOnIndex(),
            TextField::new('age')
                ->setLabel(t('label.age', [], 'shop'))
                ->setHelp(t('label.age_help', [], 'shop'))
                ->setRequired(false)
                ->hideOnIndex(),
            DateField::new('availableAt')
                ->setLabel(t('label.available_at', [], 'shop')),
            // Whether visitors may report a problem on this sheet, as the shop's setting or otherwise (see UiBundle's ReportPolicy)
            ReportStateField::new(ShopFavoriteItemProvider::OWNER_TYPE),

            ...$this->socialStatusFields(),

            // What goes with this product, chosen by hand: the calculated affinities say nothing until something has been sold, which is exactly when a new catalogue needs cross-selling most
            AssociationField::new('relatedProducts')
                ->setLabel(t('label.related_products', [], 'shop'))
                ->setHelp(t('label.related_products_help', [], 'shop'))
                ->setRequired(false)
                ->hideOnIndex()
                ->setFormTypeOption('by_reference', false)
                ->setQueryBuilder(
                    fn ($queryBuilder) => $queryBuilder
                        ->andWhere('entity.isDeleted = false')
                        ->andWhere('entity.template = false')
                        ->orderBy('entity.title', \SortDirection::Ascending)
                ),
        ];
    }

    // The card this product sells, if it sells one: what is printed on it beside the amount its items carry (see ProductItem::$giftCardValue). Left alone on an ordinary product, whose sheet the fieldset simply says nothing about
    private function giftCardFields(): array
    {
        return [
            FormField::addFieldset(t('label.gift_card_design', [], 'shop'))
                ->setHelp(t('label.gift_card_design_help', [], 'shop'))
                ->hideOnIndex(),
            TextField::new('giftCardText')
                ->setLabel(t('label.gift_card_text', [], 'shop'))
                ->setHelp(t('label.gift_card_text_help', [], 'shop'))
                ->setRequired(false)
                ->hideOnIndex(),
            BooleanField::new('giftCardScratch')
                ->setLabel(t('label.gift_card_scratch', [], 'shop'))
                ->setHelp(t('label.gift_card_scratch_help', [], 'shop'))
                ->hideOnIndex(),
        ];
    }

    // The media, the items and the blocks of the product, each in its own fieldset
    private function collectionFields(mixed $entity): array
    {
        return [
            // Media management
            FormField::addFieldset(t('label.media', [], 'shop'))
                ->hideOnIndex(),
            CollectionField::new('medias')
                ->setLabel(t('label.media', [], 'shop'))
                ->hideOnIndex()
                ->setEntryType(ProductMediaType::class)
                // What the guided product project points at, for the same reason as the items below
                ->setFormTypeOption('row_attr', ['data-shop-product-medias' => '1']),

            // Items
            FormField::addFieldset(t('label.items', [], 'shop'))
                ->setHelp(t('text.items_management', [], 'shop'))
                ->hideOnIndex(),
            CollectionField::new('items')
                ->setLabel(t('label.items', [], 'shop'))
                ->hideOnIndex()
                ->setEntryType(ProductItemType::class)
                // What the guided projects point at when they walk the user down to the prices: the entries themselves are numbered by the collection, so no id inside is stable enough to name (see ShopGuidedProjectProvider)
                ->setFormTypeOption('row_attr', ['data-shop-product-items' => '1']),

            // Blocks: what the product sheet says around its items, composed with UiBundle's kinds
            FormField::addFieldset(t('label.blocks', [], 'shop'))
                ->hideOnIndex(),
            CollectionField::new('blocks')
                ->setLabel(t('label.blocks', [], 'shop'))
                ->hideOnIndex()
                // CollectionField's "col-md-8 col-xxl-7" default would leave a nested block editor working in 7/12 of the row
                ->setColumns('col-12')
                ->setEntryType(BlockType::class)
                ->allowAdd()
                ->allowDelete()
                ->setFormTypeOption('by_reference', false)
                // The context the two sheet-only kinds declare (see config/services.yaml): it adds them to the picker here, and keeps them out of every other blocks collection of the site, where they would have no product to read
                ->setFormTypeOption('entry_options.context', 'shop_product')
                ->setFormTypeOption('row_attr', $this->blockMoveRowAttrBuilder->build(ShopBlockOwnerResolver::TYPE_PRODUCT, $entity instanceof Product ? $entity->getId() : null)),
        ];
    }

    public function configureActions(Actions $actions): Actions
    {
        $role = $this->configService->get('site-role-admin');

        // Same "export selection" as SiteBundle's PageCrudController::exportSelection() - the archive that carries a product whole (its pictures, its items and their files, its blocks and its categories) and can be uploaded back elsewhere, where the export group dumps the raw table
        $actions->add(Crud::PAGE_INDEX, Action::new('exportSelection', t('action.export_selection', [], 'shop'), 'fa fa-file-export')
            ->createAsBatchAction()
            ->linkToCrudAction('exportSelection'));
        $actions->setPermission('exportSelection', $role);

        // A template is made from a product (see the "createTemplate" action), never from an empty form, which would come back as a product
        if ($this->isTemplates()) {
            $actions->remove(Crud::PAGE_INDEX, Action::NEW);
        }

        $this->addProductActions($actions);
        $this->labelProductActions($actions);
        $this->restrictProductActions($actions, $role);

        // The batch "Delete" runs deleteEntity() below, which trashes from the catalogue and removes for good from the bin - worded for each, EasyAdmin's own "Delete" saying neither. The bin posts its batch with "trash=1", which deleteEntity() and TrashBatchDeleteTrait decide on
        return EasyAdminActionHelper::trashBatchDelete($actions, $this->isTrash(), $this->adminUrlGenerator);
    }

    // The catalogue leaves the site as a flat table dump (see ConfigBundle's TableExporter), the same way the baskets and the payments do: a product's categories and blocks live in their own link tables, which c975l:config:export-tables carries when a whole catalogue has to be replayed elsewhere
    private function exportGroup(): ActionGroup
    {
        return ActionGroup::new('export', t('label.export', [], 'shop'), 'fa fa-download')
            ->createAsGlobalActionGroup()
            ->addAction(Action::new('exportSql', 'SQL')->linkToCrudAction('exportSql'))
            ->addAction(Action::new('exportCsv', 'CSV')->linkToCrudAction('exportCsv'))
            ->addAction(Action::new('exportJson', 'JSON')->linkToCrudAction('exportJson'))
        ;
    }

    // The actions shared by the list and the sheet: the public page, its preview and the three copies
    private function sheetActions(): array
    {
        return [
            // Opens the public page of the product on the site, in a new tab - hidden while the product has no slug yet, which would point at a dead url
            Action::new('viewOnSite', t('action.view_on_site', [], 'shop'), 'fa fa-external-link-alt')
                ->linkToUrl(fn (Product $product): string => $this->generateUrl('product_display', ['slug' => $product->getSlug()]))
                ->setHtmlAttributes(['target' => '_blank'])
                ->displayIf(static fn (Product $product): bool => !$product->isHidden() && !$product->isDeleted() && '' !== (string) $product->getSlug()),
            // Opens the sheet of a product that is not online yet, in a new tab - the same page the visitor will read, minus the block cache and with a banner saying so
            Action::new('preview', t('action.preview', [], 'shop'), 'fa fa-eye')
                ->linkToUrl(fn (Product $product): string => $this->generateUrl('product_preview', ['slug' => $product->getSlug()]))
                ->setHtmlAttributes(['target' => '_blank'])
                ->displayIf(static fn (Product $product): bool => $product->isHidden() && !$product->isDeleted() && '' !== (string) $product->getSlug()),
            // Copies the product with its pictures, its items and its blocks, then opens the copy - what a catalogue of near-identical sheets is written with, rather than by retyping each one. A template is copied as a template
            Action::new('duplicate', t('action.duplicate', [], 'shop'), 'fa fa-copy')
                ->linkToUrl(fn (Product $product): string => $this->tokenizedUrl('duplicate', $product, self::DUPLICATE_CSRF_TOKEN, query: ['template' => (int) $product->isTemplate()]))
                ->displayIf(static fn (Product $product): bool => !$product->isDeleted())
                ->askConfirmation(self::titledConfirmation('confirm.duplicate')),
            // The same copy, made a template: the product stays as it is, and the texts of its items are kept for the next ones
            Action::new('createTemplate', t('action.create_template', [], 'shop'), 'fa fa-clone')
                ->linkToUrl(fn (Product $product): string => $this->tokenizedUrl('duplicate', $product, self::DUPLICATE_CSRF_TOKEN, query: ['template' => 1]))
                ->displayIf(static fn (Product $product): bool => !$product->isDeleted() && !$product->isTemplate())
                ->askConfirmation(t('confirm.create_template', [], 'shop')),
            // The other way round: a product copied from a template, hidden until it is named and priced
            Action::new('createProduct', t('action.create_product', [], 'shop'), 'fa fa-file-circle-plus')
                ->linkToUrl(fn (Product $product): string => $this->tokenizedUrl('duplicate', $product, self::DUPLICATE_CSRF_TOKEN, query: ['template' => 0]))
                ->displayIf(static fn (Product $product): bool => !$product->isDeleted() && $product->isTemplate())
                ->askConfirmation(t('confirm.create_product', [], 'shop')),
        ];
    }

    // The actions of the recycle bin: a product taken back out, or removed for good
    private function binActions(): array
    {
        return [
            // Takes a product back out of the recycle bin, with everything it still holds - it comes back hidden, its own switch having been turned on when it was trashed
            Action::new('restore', t('action.restore', [], 'shop'), 'fa fa-trash-restore')
                ->linkToUrl(fn (Product $product): string => $this->tokenizedUrl('restore', $product, self::RESTORE_CSRF_TOKEN, true))
                ->displayIf(static fn (Product $product): bool => $product->isDeleted()),
            // Removes the product for good, its pictures and its files with it - only reachable from the recycle bin
            Action::new('deletePermanently', t('action.delete_permanently', [], 'config'), 'fa fa-trash')
                ->linkToUrl(fn (Product $product): string => $this->tokenizedUrl('deletePermanently', $product, self::DELETE_PERMANENTLY_CSRF_TOKEN, true))
                ->displayIf(static fn (Product $product): bool => $product->isDeleted())
                ->askConfirmation(self::titledConfirmation('confirm.delete_permanently'))
                ->asDangerAction(),
        ];
    }

    // Puts the product actions on the list and on the sheet, in the order they are shown
    private function addProductActions(Actions $actions): void
    {
        $sheetActions = $this->sheetActions();

        // Opens the first language screen straight from the list, the way SiteBundle's pages are translated - the tabs above a sheet already opened are the only other way in, and a translation screen nobody finds translates nothing
        $translateAction = $this->contentLocaleScreen
            ->action('translate', t('action.translate', [], 'shop'), 'fa fa-language', $this->shopTranslator->getTranslatableLocales())
            ->displayIf(fn (Product $product): bool => !$product->isDeleted() && $this->shopTranslator->isActive())
        ;

        $actions
            ->add(Crud::PAGE_INDEX, $this->exportGroup())
            ->add(Crud::PAGE_INDEX, $this->trashAction())
            ->add(Crud::PAGE_INDEX, $this->templatesAction())
        ;

        // The row actions of the list, then the same sheet actions on the edit page
        foreach ([...$sheetActions, $translateAction, ...$this->binActions()] as $action) {
            $actions->add(Crud::PAGE_INDEX, $action);
        }

        foreach ($sheetActions as $action) {
            $actions->add(Crud::PAGE_EDIT, $action);
        }

        // A product is sent to the recycle bin from its own sheet too, rather than only from the row button of the list - this version of EasyAdmin puts no delete button on the edit page
        $actions->add(Crud::PAGE_EDIT, Action::DELETE);
    }

    // The row actions of the list shown as icons, their label kept as a tooltip, and "Delete" worded as the trash it is
    private function labelProductActions(Actions $actions): void
    {
        $actions->update(Crud::PAGE_INDEX, Action::EDIT, fn (Action $action) => EasyAdminActionHelper::toIconOnly(
            $this->templatesEditLink($action)->displayIf(static fn (Product $product): bool => !$product->isDeleted()),
            $this->translator->trans('action.edit', [], 'EasyAdminBundle'),
        ));

        // The other row actions, each with the label its tooltip keeps
        $labels = [
            'viewOnSite' => ['action.view_on_site', 'shop'],
            'preview' => ['action.preview', 'shop'],
            'duplicate' => ['action.duplicate', 'shop'],
            'createTemplate' => ['action.create_template', 'shop'],
            'createProduct' => ['action.create_product', 'shop'],
            'translate' => ['action.translate', 'shop'],
            'restore' => ['action.restore', 'shop'],
            'deletePermanently' => ['action.delete_permanently', 'config'],
        ];
        foreach ($labels as $name => [$key, $domain]) {
            $actions->update(Crud::PAGE_INDEX, $name, fn (Action $action) => EasyAdminActionHelper::toIconOnly(
                $action,
                $this->translator->trans($key, [], $domain),
            ));
        }

        $actions
            // "Delete" only moves the product to the recycle bin here, and says so - what actually removes it is the action of that view
            ->update(Crud::PAGE_INDEX, Action::DELETE, fn (Action $action) => EasyAdminActionHelper::toIconOnly(
                $action
                    ->setIcon('fa fa-box-archive')
                    ->askConfirmation(self::titledConfirmation('confirm.move_to_trash'))
                    ->displayIf(static fn (Product $product): bool => !$product->isDeleted()),
                $this->translator->trans('action.move_to_trash', [], 'config'),
            ))
            // Same gesture on the sheet itself, keeping its words there, where the bar has the room for them
            ->update(Crud::PAGE_EDIT, Action::DELETE, fn (Action $action) => $action
                ->setLabel(t('action.move_to_trash', [], 'config'))
                ->setIcon('fa fa-box-archive')
                ->askConfirmation(self::titledConfirmation('confirm.move_to_trash'))
                ->displayIf(static fn (Product $product): bool => !$product->isDeleted()))
        ;
    }

    // The order of the row actions, and every product action kept to the site's admin role
    private function restrictProductActions(Actions $actions, mixed $role): void
    {
        $actions
            // reorder() turns priority ordering off page-wide, so "exportSelection" leads the batch bar too - "batchDelete" is left unnamed, as naming it throws where it is disabled
            ->reorder(Crud::PAGE_INDEX, ['exportSelection', Action::EDIT, 'viewOnSite', 'preview', 'duplicate', 'createTemplate', 'createProduct', 'restore', Action::DELETE, 'deletePermanently'])
            ->reorder(Crud::PAGE_EDIT, ['viewOnSite', 'preview', 'duplicate', 'createTemplate', 'createProduct'])
            // Detail adds no information beyond what edit already shows
            ->disable(Action::DETAIL)
        ;

        // Every product action kept to the site's admin role
        $names = [Action::INDEX, Action::NEW, Action::EDIT, Action::DELETE, 'viewOnSite', 'preview', 'duplicate', 'createTemplate', 'createProduct', 'templates', 'trash', 'restore', 'deletePermanently', 'reorder', 'exportSql', 'exportCsv', 'exportJson'];
        foreach ($names as $name) {
            $actions->setPermission($name, $role);
        }
    }

    // Whether the index is showing the recycle bin rather than the catalogue - the one flag the whole screen reads, from the fields to the query
    private function isTrash(): bool
    {
        return (bool) $this->requestStack->getCurrentRequest()?->query->get('trash');
    }

    // Whether the index is showing the templates rather than the catalogue - read like the recycle bin, the menu linking a controller and never a query string
    private function isTemplates(): bool
    {
        return (bool) $this->requestStack->getCurrentRequest()?->query->get('templates');
    }

    // A template's sheet carries the flag of its list, which EasyAdmin drops from its own edit link: saving it then comes back to the templates rather than to the products
    private function templatesEditLink(Action $action): Action
    {
        return $this->isTemplates()
            ? $action->linkToUrl(fn (Product $product): string => $this->editUrl($product))
            : $action;
    }

    // The edit screen of a product, flagged as a template's where it is one
    private function editUrl(Product $product): string
    {
        $urlGenerator = $this->adminUrlGenerator
            ->unsetAll()
            ->setController(self::class)
            ->setAction(Action::EDIT)
            ->setEntityId($product->getId());

        if ($product->isTemplate()) {
            $urlGenerator->set('templates', 1);
        }

        return $urlGenerator->generateUrl();
    }

    // Toggles between "templates" and "back to the products", the same way the recycle bin does
    private function templatesAction(): Action
    {
        $action = $this->isTemplates()
            ? Action::new('templates', t('label.products', [], 'shop'), 'fa fa-box-open')
                ->linkToUrl(fn (): string => $this->indexUrl())
            : Action::new('templates', t('label.templates', [], 'shop'), 'fa fa-clone')
                ->linkToUrl(fn (): string => $this->indexUrl(['templates' => 1]));

        return $action
            ->createAsGlobalAction()
        ;
    }

    // The index, with the flag of the view it opens on
    private function indexUrl(array $query = []): string
    {
        $urlGenerator = $this->adminUrlGenerator
            ->unsetAll()
            ->setController(self::class)
            ->setAction(Action::INDEX);

        foreach ($query as $key => $value) {
            $urlGenerator->set($key, $value);
        }

        return $urlGenerator->generateUrl();
    }

    // Toggles between "recycle bin" and "back to the products", depending on which of the two is being shown
    private function trashAction(): Action
    {
        $action = $this->isTrash()
            ? Action::new('trash', t('label.products', [], 'shop'), 'fa fa-box-open')
                ->linkToUrl(fn (): string => $this->indexUrl())
            : Action::new('trash', t('action.trash', [], 'shop'), 'fa fa-trash-alt')
                ->linkToUrl(fn (): string => $this->trashIndexUrl());

        return $action
            ->createAsGlobalAction()
        ;
    }

    // The url of a row action, its csrf token in the query string - the trash ones come back to the recycle bin, so they carry the flag that view is read from
    private function tokenizedUrl(string $action, Product $product, string $tokenId, bool $trash = false, array $query = []): string
    {
        $urlGenerator = $this->adminUrlGenerator
            ->unsetAll()
            ->setController(self::class)
            ->setAction($action)
            ->setEntityId($product->getId())
            ->set('token', $this->csrfTokenManager->getToken($tokenId)->getValue());

        if ($trash) {
            $urlGenerator->set('trash', 1);
        }

        foreach ($query as $key => $value) {
            $urlGenerator->set($key, $value);
        }

        return $urlGenerator->generateUrl();
    }

    // The recycle bin both trash actions come back to, whether they ran or were refused
    private function trashIndexUrl(): string
    {
        return $this->indexUrl(['trash' => 1]);
    }

    // The catalogue, the templates or the recycle bin - never mixed, the recycle bin holding both kinds - each product read with the categories its row shows, rather than one query per row
    #[\Override]
    public function createIndexQueryBuilder(
        SearchDto $searchDto,
        EntityDto $entityDto,
        FieldCollection $fields,
        FilterCollection $filters,
    ): QueryBuilder {
        $queryBuilder = parent::createIndexQueryBuilder($searchDto, $entityDto, $fields, $filters)
            ->leftJoin('entity.categories', 'indexCategories')
            ->addSelect('indexCategories')
            ->andWhere('entity.isDeleted = :isDeleted')
            ->setParameter('isDeleted', $this->isTrash())
        ;

        if (!$this->isTrash()) {
            $queryBuilder
                ->andWhere('entity.template = :template')
                ->setParameter('template', $this->isTemplates());
        }

        return $queryBuilder;
    }

    // Deleting a product from the catalogue only moves it to the recycle bin, with everything it holds: its url answers 410 from there. Deleting it from the bin, row or batch, removes it for good
    #[\Override]
    public function deleteEntity(EntityManagerInterface $entityManager, mixed $entityInstance): void
    {
        if (!$entityInstance instanceof Product) {
            parent::deleteEntity($entityManager, $entityInstance);

            return;
        }

        // Decided by the screen the delete came from, never by the row alone: a replayed "Move to the recycle bin" on a product already there, or a stale bin selection holding one restored meanwhile, is left alone
        if ($entityInstance->isDeleted() !== $this->isTrash()) {
            return;
        }

        // From the bin, at the admin role like its row button - TrashBatchDeleteTrait checked it before the first row and says once what went, this holds EasyAdmin's single delete to the same bar
        if ($entityInstance->isDeleted()) {
            $this->denyAccessUnlessGranted((string) $this->configService->get('site-role-admin'));
            $this->productTrash->purge($entityManager, $entityInstance);

            return;
        }

        $entityInstance->setIsDeleted(true);
        $entityManager->flush();
    }

    // A renamed product leaves its old url behind, which visitors have bookmarked and search engines have indexed - a 301 sends both to the new one rather than to a 404 (see ProductUpdater, shared with the agents' edits)
    #[\Override]
    public function updateEntity(EntityManagerInterface $entityManager, mixed $entityInstance): void
    {
        if ($entityInstance instanceof Product) {
            $this->productUpdater->update($entityInstance);
        }

        parent::updateEntity($entityManager, $entityInstance);
    }

    // Takes a product back out of the recycle bin, untouched - it comes back hidden, to be read once before it is shown again
    #[AdminRoute(options: ['methods' => ['GET']])]
    public function restore(Request $request, ProductRepository $productRepository, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted($this->configService->get('site-role-admin'));

        if (!$this->isCsrfTokenValid(self::RESTORE_CSRF_TOKEN, $request->query->getString('token'))) {
            return $this->redirect($this->trashIndexUrl());
        }

        $product = $productRepository->find($request->query->getInt('entityId'));
        if (!$product instanceof Product) {
            throw $this->createNotFoundException();
        }

        $product->setIsDeleted(false);
        $entityManager->flush();

        $this->addFlash('success', $this->translator->trans('flash.product_restored', [], 'shop'));

        return $this->redirect($this->trashIndexUrl());
    }

    // Removes the product for good, its pictures and its downloadable files with it - only reachable from the recycle bin
    #[AdminRoute(options: ['methods' => ['GET']])]
    public function deletePermanently(Request $request, ProductRepository $productRepository, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted($this->configService->get('site-role-admin'));

        if (!$this->isCsrfTokenValid(self::DELETE_PERMANENTLY_CSRF_TOKEN, $request->query->getString('token'))) {
            return $this->redirect($this->trashIndexUrl());
        }

        $product = $productRepository->find($request->query->getInt('entityId'));
        if (!$product instanceof Product) {
            throw $this->createNotFoundException();
        }

        $this->productTrash->purge($entityManager, $product);

        $this->addFlash('success', $this->translator->trans('flash.product_deleted_permanently', [], 'shop'));

        return $this->redirect($this->trashIndexUrl());
    }

    public function configureCrud(Crud $crud): Crud
    {
        $listLabel = $this->isTemplates() ? 'label.templates' : 'label.products';

        return $crud
            ->showEntityActionsInlined()
            // Named in the editor's own language: with no label, EasyAdmin falls back on the class name and prints "Product" on every screen and every button
            ->setEntityLabelInSingular(t('label.product', [], 'shop'))
            ->setEntityLabelInPlural(t($listLabel, [], 'shop'))
            // The bin is the same screen as the catalogue, and says which of the two is shown rather than printing "Products" over both
            ->setPageTitle(Crud::PAGE_INDEX, t($this->isTrash() ? 'action.trash' : $listLabel, [], 'shop'))
            ->setEntityPermission($this->configService->get('site-role-admin'))
            // Carries the language tabs above the form, and nothing at all on a site declaring a single language (see ContentLocaleScreen)
            ->overrideTemplate('crud/edit', '@c975LShop/management/product_crud_edit.html.twig')
            ->setDefaultSort(['position' => 'ASC'])
            ->overrideTemplate('crud/index', '@c975LShop/management/product_crud_index.html.twig')
        ;
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add('title')
        ;
    }

    // Persists a new drag-and-drop order for the products (see product_crud_index.html.twig and UiBundle's assets/js/ea-index-sort.js)
    #[AdminRoute(path: '/reorder', options: ['methods' => ['POST']])]
    public function reorder(Request $request, EntityManagerInterface $entityManager, ProductRepository $productRepository, ShopBlockCacheInvalidator $cacheInvalidator): JsonResponse
    {
        $this->denyAccessUnlessGranted($this->configService->get('site-role-admin'));

        $payload = json_decode($request->getContent(), true) ?? [];
        if (!$this->isCsrfTokenValid('shop_product_reorder', $payload['_token'] ?? null)) {
            throw $this->createAccessDeniedException();
        }

        $ids = array_map(intval(...), (array) ($payload['ids'] ?? []));

        // Read-only, so the catalogue never enters the unit of work: a flush() would run ProductListener on every managed product, not only on the reordered ones, and restamp the whole shop's modification date and author
        $products = $productRepository->createQueryBuilder('p')
            ->orderBy('p.position', \SortDirection::Ascending)
            ->addOrderBy('p.id', \SortDirection::Ascending)
            ->getQuery()
            ->setHint(Query::HINT_READ_ONLY, true)
            ->getResult()
        ;

        $before = [];
        foreach ($products as $product) {
            $before[$product->getId()] = $product->getPosition();
        }

        $positions = $this->applyOrder($products, $ids);

        $this->writeMoved($entityManager, $cacheInvalidator, $products, $before);

        // What was persisted, so the index shows the new numbers without a reload
        return new JsonResponse(['positions' => $positions]);
    }

    // The new slots are written one by one rather than flushed, applyOrder() renumbering the whole catalogue while only the rows that actually moved need an update - and a DQL update firing no Doctrine event, the listings ordered by position are dropped here rather than by ShopCacheInvalidationListener
    /**
     * @param list<Product>    $products
     * @param array<int, ?int> $before
     */
    private function writeMoved(EntityManagerInterface $entityManager, ShopBlockCacheInvalidator $cacheInvalidator, array $products, array $before): void
    {
        $update = $entityManager->createQuery('UPDATE ' . Product::class . ' p SET p.position = :position WHERE p.id = :id');
        $moved = false;
        foreach ($products as $product) {
            if ($before[$product->getId()] === $product->getPosition()) {
                continue;
            }
            $update->setParameter('position', $product->getPosition())
                ->setParameter('id', $product->getId())
                ->execute()
            ;
            $moved = true;
        }

        if ($moved) {
            $cacheInvalidator->invalidateProducts();
        }
    }

    // The dropped rows take back the slots they held among the whole catalogue, which is then renumbered from 0 - the index is paginated and unfiltered, unlike SiteBundle's collection items, so numbering the dropped page from 0 would collide with every other page. Returns the new position of each product the payload named, the only ones the browser has a row for.
    private function applyOrder(array $products, array $ids): array
    {
        $dropped = array_values(array_filter($products, fn (Product $product) => in_array($product->getId(), $ids, true)));
        if (count($dropped) !== count($ids)) {
            throw $this->createAccessDeniedException();
        }

        $byId = [];
        foreach ($dropped as $product) {
            $byId[$product->getId()] = $product;
        }

        // Same slots, filled in the submitted order
        $slots = array_keys(array_filter($products, fn (Product $product) => isset($byId[$product->getId()])));
        foreach (array_values($ids) as $index => $id) {
            $products[$slots[$index]] = $byId[$id];
        }

        $positions = [];
        foreach (array_values($products) as $position => $product) {
            $product->setPosition($position);
            if (isset($byId[$product->getId()])) {
                $positions[$product->getId()] = $position;
            }
        }

        return $positions;
    }

    // Copies the product the action was clicked on and opens the copy, which is the screen it has to be named and priced on before it is left in the catalogue: the copy is hidden, so nothing of it is on sale before that screen is filled in. The query says whether the copy is a template (see ProductDuplicator)
    #[AdminRoute(options: ['methods' => ['GET']])]
    public function duplicate(Request $request, ProductRepository $productRepository, ProductDuplicator $productDuplicator): Response
    {
        $this->denyAccessUnlessGranted($this->configService->get('site-role-admin'));

        if (!$this->isCsrfTokenValid(self::DUPLICATE_CSRF_TOKEN, $request->query->getString('token'))) {
            throw $this->createAccessDeniedException();
        }

        $product = $productRepository->find($request->query->getInt('entityId'));
        if (!$product instanceof Product) {
            throw $this->createNotFoundException();
        }

        $template = $request->query->getBoolean('template');
        $copy = $productDuplicator->duplicate($product, $template);

        $flash = match (true) {
            $template === $product->isTemplate() => 'flash.product_duplicated',
            $template => 'flash.template_created',
            default => 'flash.product_created_from_template',
        };
        $this->addFlash('success', $this->translator->trans($flash, [], 'shop'));

        return $this->redirect($this->editUrl($copy));
    }

    // Exports the checked products (with their pictures, their items and the files those are bought for, their blocks and their categories) as a downloadable zip, meant to be re-uploaded elsewhere via ConfigBundle's ContentImportController (see ProductImportProvider) - restricted to the site's admin role, see configureActions()
    #[AdminRoute]
    public function exportSelection(AdminContext $context, BatchActionDto $batchActionDto, ProductRepository $productRepository): Response
    {
        $this->denyAccessUnlessGranted($this->configService->get('site-role-admin'));

        if (Product::class !== $batchActionDto->getEntityFqcn()) {
            throw new BadRequestHttpException();
        }

        if (!$this->isCsrfTokenValid('ea-batch-action-exportSelection-' . $batchActionDto->getEntityFqcn(), $batchActionDto->getCsrfToken())) {
            return $this->redirect($this->adminUrlGenerator->setController(self::class)->setAction(Action::INDEX)->generateUrl());
        }

        $products = $productRepository->findBy(['id' => $batchActionDto->getEntityIds()]);
        $data = $this->productExportProvider->serialize($products);

        return $this->contentExporter->export(ProductImportProvider::KIND, $data['items'], $data['files']);
    }

    #[AdminRoute]
    public function exportSql(AdminContext $context): Response
    {
        $this->denyAccessUnlessGranted($this->configService->get('site-role-admin'));

        return $this->tableExporter->export(ExportFormat::Sql, self::TABLE, $this->fetchExportRows());
    }

    #[AdminRoute]
    public function exportCsv(AdminContext $context): Response
    {
        $this->denyAccessUnlessGranted($this->configService->get('site-role-admin'));

        return $this->tableExporter->export(ExportFormat::Csv, self::TABLE, $this->fetchExportRows());
    }

    #[AdminRoute]
    public function exportJson(AdminContext $context): Response
    {
        $this->denyAccessUnlessGranted($this->configService->get('site-role-admin'));

        return $this->tableExporter->export(ExportFormat::Json, self::TABLE, $this->fetchExportRows());
    }

    private function fetchExportRows(): array
    {
        return $this->connection->fetchAllAssociative('SELECT * FROM `' . self::TABLE . '` ORDER BY `id`');
    }

    // The language this row is being written in, when it is not the one the site was written in (see ContentLocaleScreen)
    private function contentLocale(): ?string
    {
        return $this->contentLocaleScreen->locale($this->shopTranslator->getTranslatableLocales());
    }

    // Each translatable text, holding what that language already says or the source between brackets where it says nothing yet - unmapped, all of them, what is written here belonging to the translation table and mapped back overwriting the text the shop was written in
    /** @return list<FieldInterface> */
    private function translationFields(string $locale): array
    {
        $entity = $this->adminContextProvider->getContext()?->getEntity()?->getInstance();
        // Every field keyed, empty rather than absent, on a screen reached without the entity it describes: the fields below read the answer promptValues() promises whichever way this was entered
        $values = $entity instanceof Product ? $this->shopTranslator->promptValues($entity, $locale) : array_fill_keys(ShopTranslator::PRODUCT_FIELDS, null);

        return [
            FormField::addFieldset(t('label.fieldset_this_language', ['%language%' => Locales::getName($locale, $locale)], 'shop'))
                ->setHelp(t('label.fieldset_this_language_help', [], 'shop')),
            TextField::new('title')
                ->setLabel(t('label.title', [], 'shop'))
                ->setRequired(false)
                ->setFormTypeOption('mapped', false)
                ->setFormTypeOption('data', $values['title']),
            // The very type the writing screen declares: a description is rich text there, and translating it through a plain textarea showed the markup as source and stored the answer stripped of it - the translated sheet then rendering as one block where the original has paragraphs. Donovan goes with the textarea, the form theme only ever putting it under one
            TextEditorField::new('description')
                ->setLabel(t('label.description', [], 'shop'))
                ->setRequired(false)
                ->setFormTypeOption('mapped', false)
                ->setFormTypeOption('data', $values['description']),
            TextField::new('giftCardText')
                ->setLabel(t('label.gift_card_text', [], 'shop'))
                ->setRequired(false)
                ->setFormTypeOption('mapped', false)
                ->setFormTypeOption('data', $values['giftCardText']),
            ...($entity instanceof Product ? $this->itemTranslationFields($entity, $locale) : []),
        ];
    }

    // Each variant's name and description, under a fieldset named after it - three variants would otherwise read as three identical pairs, told apart by their bracketed prompt alone. A textarea, as on the writing screen (see ProductItemType)
    /** @return list<FieldInterface> */
    private function itemTranslationFields(Product $product, string $locale): array
    {
        $fields = [];
        foreach ($this->translatableItems($product) as $id => $item) {
            $values = $this->shopTranslator->promptValues($item, $locale);

            // The first fieldset carries the anchor the guided project points at: EasyAdmin numbers them, and there is nothing else on the screen that names where the variant translations start
            $fieldset = FormField::addFieldset((string) $item->getUntranslated('title'));
            if ([] === $fields) {
                $fieldset->setFormTypeOption('attr', ['data-shop-item-translations' => '1']);
            }
            $fields[] = $fieldset;
            $fields[] = TextField::new(self::itemFieldName($id, 'title'))
                ->setLabel(t('label.title', [], 'shop'))
                ->setRequired(false)
                ->setFormTypeOption('mapped', false)
                ->setFormTypeOption('data', $values['title']);
            $fields[] = TextareaField::new(self::itemFieldName($id, 'description'))
                ->setLabel(t('label.description', [], 'shop'))
                ->setRequired(false)
                ->setFormTypeOption('mapped', false)
                ->setFormTypeOption('data', $values['description'])
                // Opt-in marker read by the block form theme, which is what puts Donovan under a plain textarea
                ->setFormTypeOption('attr', ['data-ai-rephrase' => true]);
        }

        return $fields;
    }

    // The variants a language screen offers, keyed by id: one not saved yet has nothing to file a translation under
    /** @return array<int, ProductItem> */
    private function translatableItems(Product $product): array
    {
        $items = [];
        foreach ($product->getItems() as $item) {
            $id = $item->getId();
            if (null !== $id) {
                $items[$id] = $item;
            }
        }

        return $items;
    }

    // The unmapped field one text of one variant is written in, named after the variant's id - built from the product's own items on both sides, so a name forged in the POST matches no field
    private static function itemFieldName(int $id, string $field): string
    {
        return 'item_' . $id . '_' . $field;
    }

    // What the language tabs at the top of the edit screen need, and nothing at all where the row is not saved yet or the site declares a single language
    #[\Override]
    public function configureResponseParameters(KeyValueStore $responseParameters): KeyValueStore
    {
        $responseParameters = parent::configureResponseParameters($responseParameters);

        $entity = $this->adminContextProvider->getContext()?->getEntity()?->getInstance();
        $id = $entity instanceof Product ? $entity->getId() : null;
        if (null !== $id && $this->shopTranslator->isActive()) {
            $this->contentLocaleScreen->addParameters($responseParameters, self::class, $id, $this->shopTranslator->getTranslatableLocales(), $this->contentLocale());
        }

        return $responseParameters;
    }

    // What a language screen wrote, handed over to be stored on the flush that saves the row and never before it (see ContentLocaleScreen::stageOnSubmit)
    #[\Override]
    public function createEditFormBuilder(EntityDto $entityDto, KeyValueStore $formOptions, AdminContext $context): FormBuilderInterface
    {
        $formBuilder = parent::createEditFormBuilder($entityDto, $formOptions, $context);
        $contentLocale = $this->contentLocale();

        $this->contentLocaleScreen->stageOnSubmit(
            $formBuilder,
            $contentLocale,
            ShopTranslator::PRODUCT_FIELDS,
            function (object $entity, array $values) use ($contentLocale): void {
                if ($entity instanceof Product && null !== $contentLocale) {
                    $this->shopTranslator->stage($entity, $contentLocale, $values);
                }
            }
        );

        $product = $entityDto->getInstance();
        if ($product instanceof Product) {
            $this->stageItemsOnSubmit($formBuilder, $product, $contentLocale);
        }

        return $formBuilder;
    }

    // A confirmation naming the row it acts on, EasyAdmin handing the closure that row - one saved without a title is named by its id
    private static function titledConfirmation(string $key): \Closure
    {
        return static function (Product $product) use ($key): TranslatableMessage {
            $title = (string) $product->getTitle();

            return t($key, ['%title%' => '' !== $title ? $title : '#' . $product->getId()], 'shop');
        };
    }

    // Each variant's texts handed over the same way, filed under the variant rather than the product - only the fields the form really carries, a key missing from what stage() is given leaving that translation alone where a null would erase it
    private function stageItemsOnSubmit(FormBuilderInterface $formBuilder, Product $product, ?string $contentLocale): void
    {
        foreach ($this->translatableItems($product) as $id => $item) {
            $names = array_map(static fn (string $field): string => self::itemFieldName($id, $field), ShopTranslator::ITEM_FIELDS);

            $this->contentLocaleScreen->stageOnSubmit(
                $formBuilder,
                $contentLocale,
                $names,
                function (object $entity, array $values) use ($contentLocale, $item, $id): void {
                    if (!$entity instanceof Product || null === $contentLocale) {
                        return;
                    }

                    $staged = [];
                    foreach (ShopTranslator::ITEM_FIELDS as $field) {
                        if (\array_key_exists(self::itemFieldName($id, $field), $values)) {
                            $staged[$field] = $values[self::itemFieldName($id, $field)];
                        }
                    }

                    $this->shopTranslator->stage($item, $contentLocale, $staged);
                }
            );
        }
    }
}
