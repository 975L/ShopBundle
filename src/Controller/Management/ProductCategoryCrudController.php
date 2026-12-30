<?php

/*
 * (c) 2025: 975L <contact@975l.com>
 * (c) 2025: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ShopBundle\Controller\Management;

use c975L\ConfigBundle\Management\ContentLocaleScreen;
use c975L\ConfigBundle\Management\EasyAdminActionHelper;
use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\ConfigBundle\Service\Export\ContentExporter;
use c975L\ConfigBundle\Service\Export\ExportFormat;
use c975L\ConfigBundle\Service\Export\TableExporter;
use c975L\ShopBundle\Entity\ProductCategory;
use c975L\ShopBundle\Management\ProductCategoryExportProvider;
use c975L\ShopBundle\Management\ProductCategoryImportProvider;
use c975L\ShopBundle\Management\ShopBlockOwnerResolver;
use c975L\ShopBundle\Repository\ProductCategoryRepository;
use c975L\ShopBundle\Service\ProductCategoryServiceInterface;
use c975L\ShopBundle\Service\ProductUpdater;
use c975L\ShopBundle\Service\ShopTranslator;
use c975L\UiBundle\Form\BlockType;
use c975L\UiBundle\Service\BlockMoveRowAttrBuilder;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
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
use EasyCorp\Bundle\EasyAdminBundle\Field\CollectionField;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\SlugField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextEditorField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGeneratorInterface;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Intl\Locales;
use Symfony\Contracts\Translation\TranslatorInterface;

use function Symfony\Component\Translation\t;

class ProductCategoryCrudController extends AbstractCrudController
{
    private const string TABLE = 'shop_product_category';

    /** @var array<int, true>|null */
    private ?array $listedIds = null;

    public function __construct(
        private readonly AdminContextProviderInterface $adminContextProvider,
        private readonly AdminUrlGeneratorInterface $adminUrlGenerator,
        private readonly BlockMoveRowAttrBuilder $blockMoveRowAttrBuilder,
        private readonly ConfigServiceInterface $configService,
        private readonly Connection $connection,
        private readonly ContentExporter $contentExporter,
        private readonly ContentLocaleScreen $contentLocaleScreen,
        private readonly ProductCategoryExportProvider $productCategoryExportProvider,
        private readonly ProductCategoryRepository $productCategoryRepository,
        private readonly ProductCategoryServiceInterface $productCategoryService,
        private readonly ProductUpdater $productUpdater,
        private readonly ShopTranslator $shopTranslator,
        private readonly TableExporter $tableExporter,
        private readonly TranslatorInterface $translator,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return ProductCategory::class;
    }

    // A changed slug redirects the old page, as a product's does
    #[\Override]
    public function updateEntity(EntityManagerInterface $entityManager, mixed $entityInstance): void
    {
        if ($entityInstance instanceof ProductCategory) {
            $this->productUpdater->updateCategory($entityInstance);
        }

        parent::updateEntity($entityManager, $entityInstance);
    }

    public function configureFields(string $pageName): iterable
    {
        // Edit screen in another language holds only translatable text, shared values staying on the writing screen
        $contentLocale = Crud::PAGE_EDIT === $pageName ? $this->contentLocale() : null;
        if (null !== $contentLocale) {
            return $this->translationFields($contentLocale);
        }

        $entity = $this->adminContextProvider->getContext()?->getEntity()?->getInstance();

        return [
            IdField::new('id')
                ->hideOnForm(),
            TextField::new('name')
                ->setLabel(t('label.name', [], 'shop')),
            SlugField::new('slug')
                ->setLabel(t('label.slug', [], 'shop'))
                ->setTargetFieldName('name')
                ->hideOnIndex(),
            TextEditorField::new('description')
                ->setLabel(t('label.description', [], 'shop'))
                ->setHelp(t('text.category_description_help', [], 'shop'))
                ->setRequired(false)
                ->hideOnIndex(),
            IntegerField::new('position')
                ->setLabel(t('label.position', [], 'shop'))
                ->setRequired(false),

            // Category page blocks around the listing, UiBundle kinds without the two sheet-only ones needing a product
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
                ->setFormTypeOption('row_attr', $this->blockMoveRowAttrBuilder->build(ShopBlockOwnerResolver::TYPE_CATEGORY, $entity instanceof ProductCategory ? $entity->getId() : null)),
        ];
    }

    public function configureActions(Actions $actions): Actions
    {
        $role = $this->configService->get('site-role-admin');

        // Same flat table dump as the products it classifies (see ProductCrudController)
        $exportGroup = ActionGroup::new('export', t('label.export', [], 'shop'), 'fa fa-download')
            ->createAsGlobalActionGroup()
            ->addAction(Action::new('exportSql', 'SQL')->linkToCrudAction('exportSql'))
            ->addAction(Action::new('exportCsv', 'CSV')->linkToCrudAction('exportCsv'))
            ->addAction(Action::new('exportJson', 'JSON')->linkToCrudAction('exportJson'))
        ;

        // Same "export selection" as SiteBundle's PageCrudController::exportSelection() - the re-importable archive, where the group above dumps the raw table
        $actions->add(Crud::PAGE_INDEX, Action::new('exportSelection', t('action.export_selection', [], 'shop'), 'fa fa-file-export')
            ->createAsBatchAction()
            ->linkToCrudAction('exportSelection'));
        $actions->setPermission('exportSelection', $role);

        // Opens the category page in a new tab, hidden without slug or product on sale since it would 404
        $viewOnSiteAction = Action::new('viewOnSite', t('action.view_on_site', [], 'shop'), 'fa fa-external-link-alt')
            ->linkToUrl(fn (ProductCategory $category): string => $this->generateUrl('category_display', ['slug' => $category->getSlug()]))
            ->setHtmlAttributes(['target' => '_blank'])
            ->displayIf(fn (ProductCategory $category): bool => '' !== (string) $category->getSlug() && $this->isListed($category))
        ;

        // Opens the first language screen from the list, as translation tabs inside sheets would go unfound
        $translateAction = $this->contentLocaleScreen
            ->action('translate', t('action.translate', [], 'shop'), 'fa fa-language', $this->shopTranslator->getTranslatableLocales())
            ->displayIf(fn (ProductCategory $category): bool => $this->shopTranslator->isActive())
        ;

        // EasyAdmin's own Edit and Delete as icons on the list, their label kept as the title
        EasyAdminActionHelper::iconOnlyDefaults($actions, $this->translator);

        return $actions
            ->add(Crud::PAGE_INDEX, $exportGroup)
            ->add(Crud::PAGE_INDEX, $viewOnSiteAction)
            ->add(Crud::PAGE_INDEX, $translateAction)
            ->add(Crud::PAGE_EDIT, $viewOnSiteAction)
            ->update(Crud::PAGE_INDEX, 'viewOnSite', fn (Action $action) => EasyAdminActionHelper::toIconOnly(
                $action,
                $this->translator->trans('action.view_on_site', [], 'shop'),
            ))
            ->update(Crud::PAGE_INDEX, 'translate', fn (Action $action) => EasyAdminActionHelper::toIconOnly(
                $action,
                $this->translator->trans('action.translate', [], 'shop'),
            ))
            // reorder() turns priority ordering off page-wide, so "exportSelection" leads the batch bar too - "batchDelete" is left unnamed, as naming it throws where it is disabled
            ->reorder(Crud::PAGE_INDEX, ['exportSelection', Action::EDIT, 'viewOnSite', Action::DELETE])
            ->setPermission(Action::INDEX, $role)
            ->setPermission(Action::NEW, $role)
            ->setPermission(Action::EDIT, $role)
            ->setPermission(Action::DELETE, $role)
            ->setPermission('viewOnSite', $role)
            ->setPermission('exportSql', $role)
            ->setPermission('exportCsv', $role)
            ->setPermission('exportJson', $role)
            // Detail adds no information beyond what edit already shows
            ->disable(Action::DETAIL)
        ;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->showEntityActionsInlined()
            // Named in the editor's own language: with no label, EasyAdmin falls back on the class name and prints "ProductCategory" on every screen and every button
            ->setEntityLabelInSingular(t('label.category', [], 'shop'))
            ->setEntityLabelInPlural(t('label.categories', [], 'shop'))
            ->setEntityPermission($this->configService->get('site-role-admin'))
            // Carries the language tabs above the form, and nothing at all on a site declaring a single language (see ContentLocaleScreen)
            ->overrideTemplate('crud/edit', '@c975LShop/management/product_category_crud_edit.html.twig')
            ->setDefaultSort(['position' => 'ASC'])
            ->overrideTemplate('crud/index', '@c975LShop/management/product_category_crud_index.html.twig')
        ;
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add('name')
        ;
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

    // Exports checked categories as a zip for ContentImportController re-upload, admin role only
    #[AdminRoute]
    public function exportSelection(AdminContext $context, BatchActionDto $batchActionDto): Response
    {
        $this->denyAccessUnlessGranted($this->configService->get('site-role-admin'));

        if (ProductCategory::class !== $batchActionDto->getEntityFqcn()) {
            throw new BadRequestHttpException();
        }

        if (!$this->isCsrfTokenValid('ea-batch-action-exportSelection-' . $batchActionDto->getEntityFqcn(), $batchActionDto->getCsrfToken())) {
            return $this->redirect($this->adminUrlGenerator->setController(self::class)->setAction(Action::INDEX)->generateUrl());
        }

        $categories = $this->productCategoryRepository->findBy(['id' => $batchActionDto->getEntityIds()]);
        $data = $this->productCategoryExportProvider->serialize($categories);

        return $this->contentExporter->export(ProductCategoryImportProvider::KIND, $data['items'], $data['files']);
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

    // Translatable texts filled with translation or bracketed source, unmapped so they never overwrite the original
    /** @return list<FieldInterface> */
    private function translationFields(string $locale): array
    {
        $entity = $this->adminContextProvider->getContext()?->getEntity()?->getInstance();
        // Every field keyed, empty rather than absent, on a screen reached without the entity it describes: the fields below read the answer promptValues() promises whichever way this was entered
        $values = $entity instanceof ProductCategory ? $this->shopTranslator->promptValues($entity, $locale) : array_fill_keys(ShopTranslator::CATEGORY_FIELDS, null);

        return [
            FormField::addFieldset(t('label.fieldset_this_language', ['%language%' => Locales::getName($locale, $locale)], 'shop'))
                ->setHelp(t('label.fieldset_this_language_help', [], 'shop')),
            TextField::new('name')
                ->setLabel(t('label.name', [], 'shop'))
                ->setRequired(false)
                ->setFormTypeOption('mapped', false)
                ->setFormTypeOption('data', $values['name']),
            // Same rich text type as writing since a textarea stripped markup, Donovan being offered only under a textarea
            TextEditorField::new('description')
                ->setLabel(t('label.description', [], 'shop'))
                ->setRequired(false)
                ->setFormTypeOption('mapped', false)
                ->setFormTypeOption('data', $values['description']),
        ];
    }

    // What the language tabs at the top of the edit screen need, and nothing at all where the row is not saved yet or the site declares a single language
    #[\Override]
    public function configureResponseParameters(KeyValueStore $responseParameters): KeyValueStore
    {
        $responseParameters = parent::configureResponseParameters($responseParameters);

        $entity = $this->adminContextProvider->getContext()?->getEntity()?->getInstance();
        $id = $entity instanceof ProductCategory ? $entity->getId() : null;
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
            ShopTranslator::CATEGORY_FIELDS,
            function (object $entity, array $values) use ($contentLocale): void {
                if ($entity instanceof ProductCategory && null !== $contentLocale) {
                    $this->shopTranslator->stage($entity, $contentLocale, $values);
                }
            }
        );

        return $formBuilder;
    }

    // Whether the category holds a product on sale, the listed ones read once for the whole screen rather than once per row
    private function isListed(ProductCategory $category): bool
    {
        $this->listedIds ??= array_fill_keys(array_map(static fn (ProductCategory $listed): ?int => $listed->getId(), $this->productCategoryService->findAllListed()), true);

        return isset($this->listedIds[$category->getId()]);
    }
}
