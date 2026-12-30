<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ShopBundle\Service;

use c975L\ConfigBundle\Service\ConfigServiceInterface;
use c975L\ConfigBundle\Service\LocalizedUrlGenerator;
use c975L\ConfigBundle\Service\SiteLocales;
use Symfony\Component\Routing\Exception\ExceptionInterface as RoutingExceptionInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

// Single place building public urls of the three screens, host taken from "site-url" since cron writes the sitemap without a request
class ShopPublicUrlResolver
{
    public function __construct(
        private readonly ConfigServiceInterface $configService,
        private readonly LocalizedUrlGenerator $localizedUrlGenerator,
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly SiteLocales $siteLocales,
    ) {
    }

    // The canonical absolute url of a screen, the writing language's own whichever language a visitor is reading - null while "site-url" isn't configured yet, a sitemap accepting no relative url
    /** @param array<string, mixed> $parameters */
    public function resolve(string $route, array $parameters = []): ?string
    {
        $siteUrl = $this->siteUrl();

        return null === $siteUrl ? null : $siteUrl . $this->urlGenerator->generate($route, $parameters);
    }

    // Absolute url in the current language for breadcrumb and BreadcrumbList, falling back to the router's when "site-url" is unset
    /** @param array<string, mixed> $parameters */
    public function resolveLocalizedUrl(string $route, array $parameters = []): string
    {
        $siteUrl = $this->siteUrl();

        return null === $siteUrl
            ? $this->urlGenerator->generate($route, $parameters, UrlGeneratorInterface::ABSOLUTE_URL)
            : $siteUrl . $this->localizedUrlGenerator->path($route, $parameters);
    }

    // One absolute url per language for sitemap alternates, empty below two languages, without "site-url" or without the writing language
    /**
     * @param array<string, mixed> $parameters
     * @param list<string>         $locales
     *
     * @return array<string, string> hreflang => absolute url
     */
    public function resolveAlternates(string $route, array $parameters, array $locales): array
    {
        $siteUrl = $this->siteUrl();
        if (null === $siteUrl || \count($locales) < 2 || !\in_array($this->siteLocales->getDefaultLocale(), $locales, true)) {
            return [];
        }

        $alternates = [];
        foreach ($locales as $locale) {
            try {
                $alternates[$locale] = $siteUrl . $this->pathFor($route, $parameters, $locale);
            } catch (RoutingExceptionInterface) {
                // No localised twin, or none answering for these parameters: there is no group to declare rather than a sitemap that cannot be written at all
                return [];
            }
        }

        return $alternates;
    }

    // Takes a named language, since the sitemap is written without a request and the router is asked for the localised route directly
    /** @param array<string, mixed> $parameters */
    private function pathFor(string $route, array $parameters, string $locale): string
    {
        return $locale === $this->siteLocales->getDefaultLocale()
            ? $this->urlGenerator->generate($route, $parameters)
            : $this->urlGenerator->generate($route . LocalizedUrlGenerator::LOCALIZED_SUFFIX, $parameters + ['_locale' => $locale]);
    }

    // The configured host without its trailing slash, null when unconfigured - every generated path already opens with a slash, and a "site-url" saved as "https://example.com/" would otherwise double it
    private function siteUrl(): ?string
    {
        $siteUrl = trim((string) $this->configService->get('site-url'));

        return '' === $siteUrl ? null : rtrim($siteUrl, '/');
    }
}
