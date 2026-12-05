<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ShopBundle\Tests\Management;

use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\ShopBundle\Controller\Management\ShopShortcutController;
use c975L\ShopBundle\Management\MenuProvider;
use c975L\ShopBundle\Management\ShopGuidedProjectProvider;
use c975L\UiBundle\Field\ReportStateField;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGeneratorInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class ShopGuidedProjectProviderTest extends TestCase
{
    private function createAdminUrlGenerator(array &$controllers = []): AdminUrlGeneratorInterface
    {
        $generator = $this->createStub(AdminUrlGeneratorInterface::class);
        $generator->method('unsetAll')->willReturnSelf();
        $generator->method('setController')->willReturnCallback(function (string $controller) use ($generator, &$controllers) {
            $controllers[] = $controller;

            return $generator;
        });
        $generator->method('setAction')->willReturnSelf();
        $generator->method('generateUrl')->willReturn('/management/shop');

        return $generator;
    }

    private function createUrlGenerator(array &$routes = []): UrlGeneratorInterface
    {
        $generator = $this->createStub(UrlGeneratorInterface::class);
        $generator->method('generate')->willReturnCallback(
            static function (string $route) use (&$routes): string {
                $routes[] = $route;

                return '/management/' . $route;
            }
        );

        return $generator;
    }

    // SocialBundle installed by default, so every check below also walks the step only drawn with it
    private function createProvider(array &$controllers = [], array &$routes = [], array $bundles = ['c975LSocialBundle' => 'c975L\\SocialBundle\\c975LSocialBundle']): ShopGuidedProjectProvider
    {
        $configService = $this->createStub(ConfigServiceInterface::class);
        $configService->method('get')->willReturn('ROLE_ADMIN');

        return new ShopGuidedProjectProvider(
            $this->createAdminUrlGenerator($controllers),
            $configService,
            $this->createUrlGenerator($routes),
            $bundles,
        );
    }

    // The column the step points at is only drawn where SocialBundle is there to publish
    public function testTheProductParcoursShowsTheSocialColumnOnlyWithSocialBundle(): void
    {
        $steps = static fn (array $projects): array => array_column(array_column($projects, 'steps', 'slug')['shop-product'], 'highlight');

        $this->assertContains('th.product-social', $steps($this->createProvider()->getGuidedProjects()));
        $this->assertNotContains('th.product-social', $steps($this->createProvider(bundles: [])->getGuidedProjects()));
    }

    // The 8000 block GuidedProjectProviderInterface reserves this bundle, at the step of 10 it states
    public function testGetGuidedProjectsRunsTheBundleOwnBlock(): void
    {
        $projects = $this->createProvider()->getGuidedProjects();

        $this->assertSame(
            ['shop-category', 'shop-index', 'shop-product', 'shop-template', 'shop-translate', 'shop-downloadable', 'shop-gift-card', 'shop-test-mode', 'shop-export', 'shop-merchant-feed', 'shop-trash'],
            array_column($projects, 'slug'),
        );
        $this->assertSame([8010, 8015, 8020, 8022, 8025, 8030, 8040, 8050, 8060, 8065, 8070], array_column($projects, 'order'));
    }

    public function testEverySlugIsPrefixedWithTheBundleName(): void
    {
        foreach ($this->createProvider()->getGuidedProjects() as $project) {
            $this->assertStringStartsWith('shop-', $project['slug'], 'A slug is unique across every bundle contributing projects');
        }
    }

    public function testEveryProjectCarriesTheShopTranslationDomainAndSteps(): void
    {
        foreach ($this->createProvider()->getGuidedProjects() as $project) {
            $this->assertSame('shop', $project['translation_domain']);
            $this->assertNotEmpty($project['steps']);
        }
    }

    // Both catalog screens gate their own index by the site's admin role, so a parcours walking them is dropped for anybody else
    public function testEveryProjectCarriesTheAdminRole(): void
    {
        foreach ($this->createProvider()->getGuidedProjects() as $project) {
            $this->assertSame('ROLE_ADMIN', $project['role']);
        }
    }

    public function testNoStepSetsBothUrlAndHighlight(): void
    {
        foreach ($this->createProvider()->getGuidedProjects() as $project) {
            foreach ($project['steps'] as $index => $step) {
                $this->assertFalse(
                    isset($step['url']) && isset($step['highlight']),
                    sprintf('Step %d of "%s" sets both url and highlight', $index, $project['slug'])
                );
            }
        }
    }

    // Only the opening step leaves the screen, everything after it walking the one the user has been sent to - which is why creating a category and creating a product are two projects rather than one
    public function testOnlyTheFirstStepOfEachProjectCarriesAnUrl(): void
    {
        foreach ($this->createProvider()->getGuidedProjects() as $project) {
            $steps = $project['steps'];

            $this->assertArrayHasKey('url', $steps[0], sprintf('Project "%s" does not open on a screen', $project['slug']));

            foreach (array_slice($steps, 1) as $index => $step) {
                $this->assertArrayNotHasKey('url', $step, sprintf('Step %d of "%s" leaves the screen again', $index + 1, $project['slug']));
            }
        }
    }

    // Each parcours opens on the listing its task starts from, the seven written from the products one included - the shop's own page having a screen of its own, which opens straight on the single row it edits, and which the merchant feed opens on too
    public function testEachCrudProjectOpensOnItsOwnListing(): void
    {
        $controllers = [];
        $this->createProvider($controllers)->getGuidedProjects();

        $this->assertSame(
            ['ProductCategoryCrudController', 'ShopSettingsCrudController', 'ProductCrudController', 'ProductCrudController', 'ProductCrudController', 'ProductCrudController', 'ProductCrudController', 'ProductCrudController', 'ShopSettingsCrudController', 'ProductCrudController'],
            array_map(static fn (string $fqcn): string => basename(str_replace('\\', '/', $fqcn)), $controllers),
        );
    }

    // The test-mode toggle is a dashboard shortcut, not a screen of this bundle
    public function testTheTestModeProjectOpensOnTheDashboard(): void
    {
        $controllers = [];
        $routes = [];
        $this->createProvider($controllers, $routes)->getGuidedProjects();

        $this->assertSame(['management'], $routes);
    }

    // Both toggle steps highlight the button ShopShortcutController's own route renders on the dashboard, the selector read against the path that controller declares rather than against itself - a renamed path has to break the test, not the highlight
    public function testTheTestModeToggleStepsHighlightTheShortcutButton(): void
    {
        $expected = sprintf('form[action$="%s"] button', $this->toggleTestModePath());

        // Read by slug and not by rank: a project slipped into the sequence would silently move the one this checks
        $projects = array_column($this->createProvider()->getGuidedProjects(), null, 'slug');
        $highlights = array_values(array_filter(array_column($projects['shop-test-mode']['steps'], 'highlight')));

        $this->assertSame([$expected, $expected], $highlights);
    }

    // The path of the toggle, read off the #[AdminRoute] attribute by its argument name rather than by the attribute's own properties, which EasyAdmin is free to rename
    private function toggleTestModePath(): string
    {
        $attributes = new \ReflectionMethod(ShopShortcutController::class, 'toggleTestMode')->getAttributes(AdminRoute::class);

        $this->assertCount(1, $attributes, 'ShopShortcutController::toggleTestMode() no longer declares a single admin route');

        return $attributes[0]->getArguments()['path'];
    }

    // EasyAdmin renders a button as `action-<actionName>`, so a highlight guessing at the name points at nothing
    public function testEveryHighlightedActionIsAnEasyAdminOne(): void
    {
        $actions = $this->easyAdminActionNames();

        foreach ($this->createProvider()->getGuidedProjects() as $project) {
            foreach ($project['steps'] as $index => $step) {
                if (!isset($step['highlight']) || !preg_match('/^\.action-(\w+)$/', $step['highlight'], $matches)) {
                    continue;
                }

                $this->assertContains(
                    $matches[1],
                    $actions,
                    sprintf('Step %d of "%s" highlights an action EasyAdmin does not render', $index, $project['slug'])
                );
            }
        }
    }

    private function easyAdminActionNames(): array
    {
        $constants = new \ReflectionClass(Action::class)->getConstants();

        return [...array_values(array_filter(
            $constants,
            static fn (string $name): bool => !str_starts_with($name, 'TYPE_'),
            ARRAY_FILTER_USE_KEY
        )), ...$this->customActionNames()];
    }

    // The names this bundle's CRUD controllers declare themselves, read off their source: EasyAdmin renders `action-<name>` for them just the same, and a highlight pointing at one would fail the check above otherwise. Both ways of declaring one are read - `Action::new()` and the actions ContentLocaleScreen builds, which carry their name the very same way
    private function customActionNames(): array
    {
        $names = [];
        foreach (glob(\dirname(__DIR__, 2) . '/src/Controller/Management/*CrudController.php') ?: [] as $file) {
            preg_match_all("/(?:Action::new|->action)\\('(\\w+)'/", (string) file_get_contents($file), $matches);
            $names = [...$names, ...$matches[1]];
        }

        return array_values(array_unique($names));
    }

    // A form field carries `<Entity>_<property>` as its id, so a highlight naming a property the screen stopped declaring points at nothing
    public function testEveryHighlightedFieldIsStillDeclaredByItsScreen(): void
    {
        foreach ($this->createProvider()->getGuidedProjects() as $project) {
            foreach ($project['steps'] as $index => $step) {
                if (!isset($step['highlight']) || !preg_match('/(?:#|input=")(Product|ProductCategory|ShopSettings)_(\w+)/', $step['highlight'], $matches)) {
                    continue;
                }

                $this->assertContains(
                    $matches[2],
                    $this->fieldNames($matches[1]),
                    sprintf('Step %d of "%s" highlights a property %s no longer declares', $index, $project['slug'], $matches[1])
                );
            }
        }
    }

    // The properties the CRUD controller hands to configureFields(), read off its source rather than booted through EasyAdmin
    private function fieldNames(string $entity): array
    {
        $source = (string) file_get_contents(\dirname(__DIR__, 2) . '/src/Controller/Management/' . $entity . 'CrudController.php');
        preg_match_all("/Field::new\\('(\\w+)'/", $source, $matches);

        // UiBundle's report field names its property itself, whatever kind of thing it is given
        return str_contains($source, 'ReportStateField::new(') ? [...$matches[1], ReportStateField::PROPERTY] : $matches[1];
    }

    // The collection holding the prices is numbered by EasyAdmin, so the projects point at the attribute ProductCrudController sets on it instead of at an id that moves with the entries
    public function testTheItemsCollectionIsHighlightedByItsOwnAttribute(): void
    {
        $source = (string) file_get_contents(\dirname(__DIR__, 2) . '/src/Controller/Management/ProductCrudController.php');

        $this->assertStringContainsString("'data-shop-product-items' => '1'", $source);
    }

    // The medias collection is numbered just the same, so the product project points at its own attribute too
    public function testTheMediasCollectionIsHighlightedByItsOwnAttribute(): void
    {
        $source = (string) file_get_contents(\dirname(__DIR__, 2) . '/src/Controller/Management/ProductCrudController.php');

        $this->assertStringContainsString("'data-shop-product-medias' => '1'", $source);
    }

    // The price, the file and the card value sit inside numbered entries, so their steps point at the attributes ProductItemType sets on their rows
    public function testTheItemFieldsAreHighlightedByTheirOwnAttributes(): void
    {
        $source = (string) file_get_contents(\dirname(__DIR__, 2) . '/src/Form/ProductItemType.php');

        foreach (['data-shop-item-price', 'data-shop-item-file', 'data-shop-item-gift-card-value'] as $attribute) {
            $this->assertStringContainsString("'{$attribute}' => '1'", $source);
        }
    }

    // The fieldsets of the language screen are numbered by EasyAdmin just the same, so the translate project points at the attribute ProductCrudController sets on the first variant one
    public function testTheItemTranslationFieldsetIsHighlightedByItsOwnAttribute(): void
    {
        $source = (string) file_get_contents(\dirname(__DIR__, 2) . '/src/Controller/Management/ProductCrudController.php');

        $this->assertStringContainsString("'data-shop-item-translations' => '1'", $source);
    }

    // The blocks of the shop's own page are numbered by EasyAdmin just the same, so the project points at the attribute ShopSettingsCrudController sets on the collection
    public function testTheShopBlocksCollectionIsHighlightedByItsOwnAttribute(): void
    {
        $source = (string) file_get_contents(\dirname(__DIR__, 2) . '/src/Controller/Management/ShopSettingsCrudController.php');

        $this->assertStringContainsString("'data-shop-settings-blocks' => '1'", $source);
    }

    // The feed's urls are not a field, so the project points at the attribute the shop's own screen sets around them
    public function testTheMerchantFeedUrlsAreHighlightedByTheirOwnAttribute(): void
    {
        $source = (string) file_get_contents(\dirname(__DIR__, 2) . '/templates/management/shop_settings_crud_edit.html.twig');

        $this->assertStringContainsString('<div data-shop-merchant-feed>', $source);
    }

    // A label or description with no translation reads as its own key in the panel, in whichever locale it is missing from
    public function testEveryLabelAndDescriptionIsTranslatedInEveryLocale(): void
    {
        foreach (['en', 'fr', 'es'] as $locale) {
            $translated = $this->translatedKeys($locale);

            foreach ($this->createProvider()->getGuidedProjects() as $project) {
                foreach ([$project, ...$project['steps']] as $item) {
                    $this->assertContains($item['label'], $translated, sprintf('"%s" is missing from the %s catalogue', $item['label'], $locale));
                    if (isset($item['description'])) {
                        $this->assertContains($item['description'], $translated, sprintf('"%s" is missing from the %s catalogue', $item['description'], $locale));
                    }
                }
            }
        }
    }

    // The voice-over lives in its own catalogue, and a narration missing from one locale is only ever heard - never read - so nothing else catches it. The menu rows are read here too, their narrations being reached by no other test
    public function testEveryNarrationIsWrittenInEveryLocale(): void
    {
        foreach (['en', 'fr', 'es'] as $locale) {
            $narrated = $this->translatedKeys($locale, 'shop_narration');

            foreach ($this->narrationKeys() as $key) {
                $this->assertContains($key, $narrated, sprintf('"%s" is missing from the %s narration catalogue', $key, $locale));
            }
        }
    }

    // Every narration the bundle declares: the projects and their steps, plus the menu sections and links MenuProvider contributes to the shared dashboard
    private function narrationKeys(): array
    {
        $keys = [];

        foreach ($this->createProvider()->getGuidedProjects() as $project) {
            foreach ([$project, ...$project['steps']] as $item) {
                if (isset($item['narration'])) {
                    $keys[] = $item['narration'];
                }
            }
        }

        $menuProvider = new MenuProvider();
        foreach ([...$menuProvider->getMenus(), ...$menuProvider->getLinks()] as $entry) {
            if (isset($entry['narration'])) {
                $keys[] = $entry['narration'];
            }
        }

        return array_values(array_unique($keys));
    }

    private function translatedKeys(string $locale, string $domain = 'shop'): array
    {
        $xliff = new \DOMDocument();
        $xliff->load(\dirname(__DIR__, 2) . '/translations/' . $domain . '.' . $locale . '.xlf');

        $keys = [];
        foreach ($xliff->getElementsByTagName('source') as $source) {
            $keys[] = $source->textContent;
        }

        return $keys;
    }
}
