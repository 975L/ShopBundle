<?php

/*
 * (c) 2025: 975L <contact@975l.com>
 * (c) 2025: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ShopBundle\Controller;

use c975L\ConfigBundle\Service\LocalizedRouteNegotiator;
use c975L\ShopBundle\Repository\ShopSettingsRepository;
use c975L\ShopBundle\Service\ShopServiceInterface;
use c975L\ShopBundle\Service\ShopTranslatedLocales;
use c975L\ShopBundle\Service\ShopTranslator;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ShopController extends AbstractController
{
    // Named rather than imported: SiteBundle is not a dependency of this one
    private const string SITE_BUNDLE = 'c975LSiteBundle';

    public function __construct(
        private readonly ShopServiceInterface $shopService,
        private readonly ShopSettingsRepository $shopSettingsRepository,
        private readonly LocalizedRouteNegotiator $negotiator,
        private readonly ShopTranslatedLocales $translatedLocales,
        private readonly ShopTranslator $shopTranslator,
    ) {
    }

    // Localised shop index, the writing language keeping "/shop" exactly, matching nothing on single-language shops
    #[Route(
        '/{_locale}/shop',
        name: 'shop_index_localized',
        requirements: ['_locale' => '%c975l_config.locales_pattern%'],
        methods: ['GET']
    )]
    #[Route(
        '/shop',
        name: 'shop_index',
        methods: ['GET']
    )]
    public function index(Request $request): Response
    {
        $askedLanguage = $this->negotiator->redirectToAskedLanguage($request, $this->translatedLocales->forShop(), 'shop_index');
        if (null !== $askedLanguage) {
            return $this->negotiator->vary($request, $askedLanguage);
        }

        // Read once for the two things the index takes from it, the row being absent on a shop that never opened the back-office screen
        $settings = $this->shopSettingsRepository->findSingle();

        // Translated intro applied for this render only, not postLoad, so back office keeps the written text
        $this->shopTranslator->apply(null === $settings ? [] : [$settings]);

        return $this->negotiator->vary($request, $this->render(
            '@c975LShop/shop/index.html.twig',
            [
                'order' => $this->shopService->getOrder($request->query),
                'filters' => $this->shopService->getFilters($request->query),
                // The shop's own line - null until the editor writes one, the template then falling back to the sentence the back-office menu describes the shop link with
                'shopIntro' => $settings?->getIntro(),
                // What the editor composed above the listing - null on a shop that never opened the screen, which renders nothing rather than failing on a row that was never created
                'shopSettings' => $settings,
            ]
        ));
    }

    // TERMS OF SALES
    #[Route(
        '/shop/terms-of-sales',
        name: 'shop_terms_of_sales',
        methods: ['GET']
    )]
    public function termsOfSales(): Response
    {
        // Steps aside for SiteBundle's imported page to avoid two contracts, checking registered bundles not class_exists()
        if (array_key_exists(self::SITE_BUNDLE, (array) $this->getParameter('kernel.bundles'))) {
            throw $this->createNotFoundException();
        }

        return $this->render('@c975LShop/shop/terms_of_sales.html.twig');
    }

    // REDIRECT
    #[Route(
        '/shop/management',
        name: 'shop_management_redirect',
        methods: ['GET']
    )]
    public function managementRedirect(): Response
    {
        return $this->redirectToRoute('management');
    }
}
