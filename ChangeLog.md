# Changelog

## v2.37.0

Interface in twelve more languages

- Interface in Greek, Romanian, Czech, Slovak, Hungarian, Bulgarian, Croatian, Slovenian, Estonian, Latvian, Lithuanian and Icelandic, the spoken narrations staying in English, French and Spanish (01/01/2027)

## v2.36.1

CI actions up to date

- CI actions bumped: setup-php 2.41.0, codeql-action v4.39.7 (01/01/2027)

## v2.36.0

Interface in Danish and Polish

- Interface in Danish and Polish, the spoken narrations staying in English, French and Spanish (31/12/2026)

## v2.35.0

Interface in seven more languages

- Interface in Italian, German, Portuguese, Dutch, Swedish, Norwegian and Finnish, the spoken narrations staying in English, French and Spanish (31/12/2026)
- Guided projects: export group quoted under its real name (31/12/2026)

## v2.34.15

Seeded e-mails in the site's languages, empty shop not indexed

- E-mails: seeded in the languages the site offers and the bundle ships, no longer always in French, English and Spanish (30/12/2026)
- Requires `c975l/core-bundle` ^1.129.14 (30/12/2026)
- Empty shop: `noindex` on its index and nothing in the sitemap until a product is on sale (31/12/2026)
- `shop_products_count()`: Twig function counting the products on sale (31/12/2026)

## v2.34.14

License headers and shorter comments

- Shop settings: list restricted to administrators (30/12/2026)
- License header on every source file (30/12/2026)
- Comments: shortened, one line each, in English (30/12/2026)

## v2.34.13

CI no longer failing on an outage of Codacy

- CI: upload of the coverage to Codacy no longer blocking (26/12/2026)

## v2.34.12

Contact address of the 975L Community

- Contact address of the 975L Community author given in `composer.json` (25/12/2026)

## v2.34.11

Listings read in fewer rows

- Listing, search and category pages: medias, categories and items read in one query each, no longer multiplied by one another (24/12/2026)
- Products block with a maximum: only the cards shown are read, at random included (24/12/2026)
- Shop listing: a page number far past the end shows an empty page instead of an error (24/12/2026)
- Category pages: products sharing a position ordered by id, like the listing (24/12/2026)

## v2.34.10

Prices without their zeros

- Prices of the listing, the product sheet, the add button, the recommendations and the price filter written without their decimals when they are zeros, "12 €" yet "12,50 €" (23/12/2026)
- Required `c975l/payment-bundle` ^6.39.5 (23/12/2026)

## v2.34.9

Block display dates kept on copies and read by the product sheet

- `c975l/core-bundle` required at `^1.124`, `symfony/clock` required (22/12/2026)
- `ProductDuplicator`: a copied block keeps its display dates (22/12/2026)
- `shop_block_sheet_kinds()`: a hidden block or one out of its display dates leaves the hardcoded section it replaces in place, the sheet's cached data expiring at its next date (22/12/2026)

## v2.34.8

Under development warning and Composer stability settings removed

- Removed the README's "bundle under development" warning (21/12/2026)
- Removed `minimum-stability: dev` and `prefer-stable` from `composer.json`, every dependency resolving to a stable release (21/12/2026)

## v2.34.7

Product offers passing their price to the shipping details

- Product offers passing their price to `OfferSnippetBuilder::shippingDetails()`, an article at or above the free shipping threshold published with a zero rate (21/12/2026)
- Requiring `c975l/payment-bundle` ^6.36.2 (21/12/2026)

## v2.34.6

Empty category answering 404 rather than a noindex page

- Answered 404 on a category holding no available product, filed by search engines as a soft 404 (21/12/2026)
- Hid the back office's "View on site" action on a category holding no available product (21/12/2026)

## v2.34.5

Guided projects and shared code moved onto CoreBundle's bases

- Moved the guided projects onto CoreBundle's `AbstractGuidedProjectProvider` (19/12/2026)
- Removed the narrations of whole projects, never read (19/12/2026)
- Moved the narration test onto CoreBundle's `NarrationCatalogueTestCase` (19/12/2026)
- Moved the block forms onto CoreBundle's `AbstractBlockType` (19/12/2026)
- Moved `ShopTranslator` onto CoreBundle's `AbstractRowTranslator` (19/12/2026)
- Refused a row of another bundle in `ShopTranslator` rather than filing it under the shop's settings (19/12/2026)
- Moved the creation, modification and user fields of the entities onto CoreBundle's traits (19/12/2026)
- Required `c975l/core-bundle` ^1.123 (19/12/2026)

## v2.34.4

Commented-out sample queries removed from the repositories

- Removed the MakerBundle sample queries left commented out in the repositories (19/12/2026)
- Fixed the catalog release day test failing on the day it was written for (19/12/2026)

## v2.34.3

Product back-office fields and actions split into smaller methods

- Product back-office fields and actions built by smaller private methods, unchanged on screen (18/12/2026)

## v2.34.2

Catalog's product shown by its release day

- A product a catalog creates ahead of its release, or on its day, is no longer hidden: it enters the listings on that day by itself (18/12/2026)
- The page of a product not out yet and the stock alert's unsubscribe page print their text instead of its bare key (18/12/2026)
- Licence header added to the classes missing it (18/12/2026)

## v2.34.1

Item set aside by the catalog shown again once sold again

- An item the catalog set aside is shown again when the catalog sells it again, one the editor hid staying hidden (`ProductItem::$withdrawn`, new column) (17/12/2026)

## v2.34.0

Item of an image or a file read only when asked for

- [BC-Break] `ProductItemMedia::$productItem` and `ProductItemFile::$productItem` replaced by lazy `productItems` collections, `getProductItem()` and `setProductItem()` unchanged (17/12/2026)

## v2.33.2

Product index reading the categories with each product

- Product index reading the categories with each product (17/12/2026)

## v2.33.1

EasyAdmin 5.11 required

- `easycorp/easyadmin-bundle` ^5.11 required (12/12/2026)

## v2.33.0

Visitors report a problem on a product sheet

- Added `ProductReportTargetProvider` and the "report a problem" fold on the product sheet, closed by default and set per product on its form (05/12/2026)
- `c975l/core-bundle` ^1.112.1 required (05/12/2026)

## v2.32.0

Sections other bundles add to a product drawn on its sheet

- Added slots on the product sheet drawing the sections UiBundle's page section providers add to a product (05/12/2026)
- Rector and PHPStan no longer pinned, the CI installing Rector in its latest release again (05/12/2026)

## v2.31.5

Quality tools updated

- Quality tools updated to PHPStan 2.4.0 and Rector 2.9.3 (04/12/2026)

## v2.31.4

Rector and PHPStan pinned

- Rector and PHPStan pinned in require-dev to the versions checked on every c975L bundle, Rector no longer installed by the CI (04/12/2026)

## v2.31.3

OpenSSF Scorecard

- OpenSSF Scorecard run weekly, its badge in the README (04/12/2026)

## v2.31.2

CI actions bumped, Dependabot grouped in one pull request

- CI actions bumped: checkout v7.0.1, setup-php 2.40.0, setup-python v7.1.0 (04/12/2026)
- Dependabot groups the action updates in one monthly pull request (04/12/2026)

## v2.31.1

Security policy, CI actions pinned by SHA

- Added `SECURITY.md`, vulnerabilities reported privately through GitHub (03/12/2026)
- CI actions pinned by SHA, kept up to date by Dependabot (03/12/2026)

## v2.31.0

MCP tools for items, prices, visibility, the bin and the shop page

- Added `Service\ProductTrash`, the permanent deletion of a product shared by its screen and the MCP tools (30/11/2026)
- Added `shop_items`, `shop_item_save`, `shop_item_delete`, `shop_details_edit`, `shop_visibility`, `shop_trashed`, `shop_trash`, `shop_restore`, `shop_purge`, `shop_settings` and `shop_settings_edit` (`Mcp\ShopAdminTools`) (30/11/2026)
- `ShopBlockOwnerResolver` tells the MCP block tools the role and the block picker context of its screens (`BlockOwnerScreenInterface`) (30/11/2026)
- Requires `c975l/core-bundle` ^1.108 for `McpGuard` and `BlockOwnerScreenInterface` (30/11/2026)

## v2.30.0

A catalog product follows its release day

- A product written by a catalog takes the day it comes out from it, showing only that day and selling nothing before (26/11/2026)

## v2.29.0

A product dated ahead shows only its day

- The sheet of a product dated ahead shows its title and its day only, neither its texts nor its pictures, kept out of search engines, the preview keeping the whole sheet (26/11/2026)

## v2.28.0

Merchant feed states delivery times and every product picture in high resolution

- `ProductMerchantFeed`: `g:shipping` carries the handling and transit days the sheet's graph states (25/11/2026)
- `ProductMerchantFeed`: the product's other pictures go out as `g:additional_image_link`, ten at most (25/11/2026)
- `ProductImageUrlResolver::allForProduct()` added (25/11/2026)
- `ProductMedia` implements `VichMultiSizeImageInterface`: a `-highres.webp` 2000 pixels wide is kept beside each new product picture (25/11/2026)
- `ProductImageUrlResolver` hands the feed the `-highres` sibling when it is on disk and wider than the stored file (25/11/2026)

## v2.27.3

Markdown lint allows the centred README banner

- `.markdownlint.json` allows the `p` and `img` elements the centred banner uses (23/11/2026)

## v2.27.2

README banner centred, showcase film shown

- The contents of the README shown as a plain list again under its reference (23/11/2026)
- README banner centred, the showcase film's poster under the links, opening its YouTube video (23/11/2026)
- README support tip moved under its "Why" section (23/11/2026)

## v2.27.1

README opened on a short overview for humans

- README opened on a short overview for humans, the reference folded below it (23/11/2026)

## v2.27.0

Category tools on the site's MCP endpoint, category slugs redirected

- `ShopCategoryTools`: an agent lists the categories with their product counts, reads one, adds an empty one and writes its name, description and slug (23/11/2026)
- `shop_edit` files a product under the category ids given, replacing its own (23/11/2026)
- `shop_list`, `shop_get` and `shop_edit` give each category of a product with its id (23/11/2026)
- `ShopMcpAccess` added: role check, validation and slug making shared by the shop's tools (23/11/2026)
- MCP instructions and both edit tools say an edit of a visible product or category is live at once (23/11/2026)
- `ProductUpdater::updateCategory()` redirects a category's changed slug, for the back office and the agents alike (23/11/2026)
- `ProductCategoryRepository::findWithProductCount()` added (23/11/2026)
- `ProductCategory` name and slug refused blank (23/11/2026)
- A saved product drops the `shop_categories` cache tag too (23/11/2026)
- [BC-Break] `ShopMcpProvider` takes `ProductCategoryRepository`, `ShopMcpAccess` and `ShopCategoryTools` in place of the config, security, slugger and validator (23/11/2026)
- [BC-Break] `ProductCategoryCrudController` takes `ProductUpdater` (23/11/2026)

## v2.26.1

`php-http/discovery` plugin allowed in `allow-plugins`

- `php-http/discovery` plugin allowed in `allow-plugins`, as in the other bundles (21/11/2026)

## v2.26.0

Catalog tools on the site's MCP endpoint

- `ShopMcpProvider`: an agent lists and reads the products with their items, adds a hidden one and writes its title, description and slug, with the rights of its token's account (21/11/2026)
- `ShopMcpProvider` checks a product with the back office's constraints and saves an edit through `ProductUpdater` (21/11/2026)
- `ProductUpdater` added: dates a product's edit and redirects its old url on a slug change, for the back office and the agents alike (21/11/2026)
- [BC-Break] `ProductCrudController` takes `ProductUpdater`, its private `redirectSlugChange()` moved there (21/11/2026)
- Requires `c975l/core-bundle` ^1.96, which serves the MCP endpoint (21/11/2026)
- `php-http/discovery` plugin declared disabled in `allow-plugins`, so `composer qa` no longer stops on its prompt (21/11/2026)

## v2.25.0

[BC-Break] Product, product item and affinity dates stored as immutable dates

- [BC-Break] Every date column is `datetime_immutable` or `date_immutable`, its getter returning `\DateTimeImmutable` (17/11/2026)
- Date setters still accept any `\DateTimeInterface`, stored immutable (17/11/2026)
- Date query parameters and date form fields immutable too (17/11/2026)
- Requires `c975l/core-bundle` ^1.91 and `c975l/payment-bundle` ^6.27, their basket, payment and config dates being immutable (17/11/2026)

## v2.24.1

CI replay runs the other PHP versions in parallel

- `bin/ci.sh`: tests on the other PHP versions run in parallel with `composer qa`, each in its own copy, its log shown only on failure (12/11/2026)
- `bin/ci.sh`: identical in every bundle, the versions printed are those of the binaries `composer qa` runs (12/11/2026)

## v2.24.0

Refunds, release dates and one currency held server side

- README, skills and whatsnew name the age verification without its service (11/11/2026)
- Catalog listeners run on `prePersist` and `preUpdate` instead of `preFlush`, a visitor's flush no longer re-signing a product (12/11/2026)
- An item's slug is given off its title once, kept on a rename (12/11/2026)
- Catalog listeners no longer take `EntityManagerInterface` nor `SluggerInterface`, and `UserTrait::setUser()` gives way to the private `stampUser()` (12/11/2026) [BC-Break]
- `ProductItemFileListener` removed, `ProductItemMediaListener` signing the item's file as well (12/11/2026) [BC-Break]
- `Product::validateItemSlugs()` refuses a new item whose title gives a slug already taken (12/11/2026)
- `ProductBasketItemProvider` refuses an item of a product dated ahead, `Product::isReleased()` being the one reading of the date (12/11/2026)
- `ProductBasketItemProvider` implements `RefundableBasketItemProviderInterface`: a refund gives the stock back and ends the download links (12/11/2026)
- `ProductBasketItemProvider` counts no stock for a basket paid in test mode (12/11/2026)
- `ProductBasketItemProvider` takes `ProductItemDownloadRepository` (12/11/2026) [BC-Break]
- `ProductItemRepository::releaseOrdered()` gives a refunded stock back, never below 0 (12/11/2026)
- `ProductItemRepository` takes `ShopBlockCacheInvalidator`, `releaseOrdered()` dropping the cached cards itself (12/11/2026) [BC-Break]
- `ProductItemDownloadRepository::expireByBasket()` ends a refunded order's links (12/11/2026)
- `ProductItemDownloadController` and its message handler serve nothing for a basket no longer settled (12/11/2026)
- `ProductItemDownloadController` takes `BasketRepository` (12/11/2026) [BC-Break]
- `c975l:shop:releases:refresh`, scheduled right after midnight, drops the cached product blocks on the day a product comes out, looking back three days for a missed run (12/11/2026)
- `ProductRepository::hasReleaseBetween()` added (12/11/2026)
- Reordering the products invalidates the cached listings (12/11/2026)
- A product saved in the back office is dated, its items and pictures included (12/11/2026)
- Basket recommendations read the affinities in one query (`ProductAffinityRepository::getScoresFor()`) (12/11/2026)
- Products picked by hand are left out of the recommendations before their release date (12/11/2026)
- One currency, `shop-currency`, shown in the cards, the sheet, the filters, the structured data and the feed (`shop_currency()`) (12/11/2026)
- `ProductStateServiceInterface::getCurrency()` added (12/11/2026) [BC-Break]
- Gift cards issued in the currency the basket was charged in (12/11/2026)
- Saving `shop-currency` drops the cached product blocks (12/11/2026)
- `ShopCacheInvalidationListener` drops its tags once the flush is committed (`PostFlushTagInvalidationTrait`), and takes `TagAwareCacheInterface` (12/11/2026) [BC-Break]
- Stock alert unsubscribe link opens a confirmation, only its POST (csrf checked, a mismatch told why) unsubscribing (12/11/2026)
- `findByBlockIds()` of products, categories and settings shared in `BlockOwnerRepositoryTrait`: filtered through `EXISTS`, blocks fetched whole in the same query (12/11/2026)
- Instant search looks for a typed `%` or `_` as itself (12/11/2026)
- `ShopBlockCacheInvalidator::PRODUCT_TAGS` and `CATEGORY_TAGS`, read by the listener too (12/11/2026)
- `ShopBlockCacheInvalidator` drops its tags at once outside a transaction, after it otherwise (next flush outside one, end of the request, command or message), and takes the DBAL `Connection` (12/11/2026)
- Archive import refuses an AVIF picture, as the picture upload does (12/11/2026)
- Item form no longer offers a currency field (12/11/2026)
- Item form no longer resets VAT to 0 on every edit (12/11/2026)
- Instant search capped at `ProductRepository::SEARCH_LIMIT` products in the shop's own order, fetch-joined and translated (12/11/2026)
- Category selector redirects to the localized url of the page it was drawn on (12/11/2026)
- Prices, stock, VAT, weight and gift card value bounded, string columns kept to their length (12/11/2026)
- Product title required (12/11/2026)
- Health check no longer reports a withdrawn item with past sales as oversold (12/11/2026)
- Health check no longer reports a refunded order as undelivered (12/11/2026)
- Archive import: every manifest path through `ArchivePath::resolve()`, stored names kept to allowed extensions, pictures to the image types read off their bytes, the archive's copy left in place (12/11/2026)
- Archive import writes the creation dates before its single flush (12/11/2026)
- `ProductCatalogWriter` names a new item through `ProductItem::slugFor()` (12/11/2026)
- Stock alert form follows `FormBotProtection`: an untimed POST shown back with `text.form_resend`, the timer armed at display (12/11/2026)
- Product, category and shop JSON-LD printed from a capture, without `|raw` (12/11/2026)
- AI search card offers the basket button on a single visible item (12/11/2026)
- `tests/CodeRulesTest.php` replays ConfigBundle's `CodeRulesTestCase` (12/11/2026)
- `c975l/core-bundle` required in ^1.90 (12/11/2026)
- `c975l/payment-bundle` required in ^6.26 (12/11/2026)

## v2.23.0

A product for adults is verified at the checkout, not in the basket

- `ProductBasketItemProvider::validateAddition()` no longer refuses a product for adults (11/11/2026)
- `ProductBasketItemProvider::toBasketData()` carries the product's `age` on the line, for PaymentBundle's checkout (11/11/2026)
- `ProductBasketItemProvider` no longer takes `AgeVerifier` (11/11/2026) [BC-Break]
- Product sheet says a product of 18 or more is paid for once the visitor's age is verified, in place of the gate (11/11/2026)
- `c975l/payment-bundle` required in ^6.25.0 (11/11/2026)

## v2.22.0

Products for adults wait behind the go.cam age verification

- Product sheet draws CoreBundle's `AgeGate` for a product of 18 or more (11/11/2026)
- `ProductBasketItemProvider::validateAddition()` refuses an adult product until the visitor is verified (11/11/2026)
- `ProductItemDownloadController` draws `item_age_gate.html.twig` in place of an adult product's file, its link left unspent (11/11/2026)
- `ProductItemDownloadController` and `ProductBasketItemProvider` take `AgeVerifier` (11/11/2026) [BC-Break]
- Product age's help and guided step say a product of 18 or more waits for the age verification (11/11/2026)
- `c975l/core-bundle` required in ^1.89.0 (11/11/2026)
- Trash, permanent delete and duplicate confirmations name the product they act on (11/11/2026)
- `easycorp/easyadmin-bundle` required in ^5.10 (11/11/2026)

## v2.21.0

Shipping and return nodes come from PaymentBundle

- `ProductSnippetBuilder`: shipping and return nodes built by PaymentBundle's `OfferSnippetBuilder` (10/11/2026)
- `ProductSnippetBuilder`: a product naming no brand carries `shop-name` (10/11/2026)
- `ProductSnippetBuilder` takes `OfferSnippetBuilder` in place of `ConfigServiceInterface` and `ShippingRateResolverInterface` (10/11/2026) [BC-Break]
- `c975l/payment-bundle` required in ^6.24 (10/11/2026)
- `ProductMerchantFeed`: `g:identifier_exists` is `no` for any item without a GTIN (10/11/2026)
- `label.brand_help` states the shop's name stands in for an empty brand (10/11/2026)

## v2.20.0

Feed and sheet graph publish the product's picture only

- `ProductMerchantFeed`: `g:image_link` is always the product's first picture (05/11/2026)
- `ProductSnippetBuilder`: offers carry no `image`, `$itemImageUrls` removed from `buildProduct()` (05/11/2026) [BC-Break]
- `ProductImageUrlResolver::forItems()` removed (05/11/2026) [BC-Break]
- `ProductJsonLdExtension` no longer takes `ProductImageUrlResolver` (05/11/2026)
- Guided project `shop-merchant-feed` states the 500 x 500 pixels Google requires (05/11/2026)

## v2.19.0

CI tests PHP 8.5 and 8.6, bin/ci.sh replays them locally

- CI runs the tests on PHP 8.5 and 8.6 besides the quality job on 8.4 (03/11/2026)
- `bin/ci.sh` runs the tests on each other PHP version installed locally (03/11/2026)
- `ProductMerchantFeed::NAMESPACE` becomes `XML_NAMESPACE` (03/11/2026) [BC-Break]
- `bin/ci.sh`: Composer states why a PHP version failed to resolve (03/11/2026)

## v2.18.0

Removed dead ProcessMediaMessage

- Removed `ProcessMediaMessage` (02/11/2026)
- Corrected `bin/ci.sh` comment and message: vendor holds copies, not symlinks (02/11/2026)
- `bin/ci.sh` installs the latest lizard instead of 1.17.31 (02/11/2026)

## v2.17.0

Stock counted by the database, pictures only, editor text sanitized

- `ProductBasketItemProvider::countOrdered()`: stock claimed by a conditional `UPDATE`, an oversold order logged as critical (01/11/2026)
- `ShopAlertProvider`: a dashboard alert names the items sold past their stock (01/11/2026)
- `ProductItemMediaType`, `ProductMediaType`: pictures only (`image/jpeg`, `png`, `webp`, `gif`) (01/11/2026)
- `category/display`, `Product/Description`, `Button/Button`: `|raw` replaced with `|sanitize_html('c975l.rich')` (01/11/2026)
- Requires `c975l/core-bundle` ^1.85.0 (01/11/2026)

## v2.16.8

Recycle bin emptied through ConfigBundle's TrashBatchDeleteTrait

- `ProductCrudController`: the bin's batch goes through `TrashBatchDeleteTrait`, one message for the selection (31/10/2026)
- `ProductCrudController::deleteEntity()`: removing for good requires the admin role (31/10/2026)
- `ProductCrudController`: the bin titled through `action.trash`, `label.trash` removed (31/10/2026)
- Requires `c975l/core-bundle` ^1.84.0 (31/10/2026)

## v2.16.7

Recycle bin emptied in a batch, and titled as such

- `ProductCrudController`: batch "Delete" worded per screen, and removing the selection for good from the bin (31/10/2026)
- `ProductCrudController`: deletion decided by the screen, a stale catalogue tab no longer removing a trashed product (31/10/2026)
- `ProductCrudController`: recycle bin titled "Recycle bin" rather than "Products", `label.trash` added (31/10/2026)
- `ProductCrudController`: removal for good shared by the row button and the batch action (31/10/2026)
- Recycle bin guided project and its narration mention the batch gestures (31/10/2026)
- `action.move_to_trash` and `action.delete_permanently` read from ConfigBundle's `config` catalog (31/10/2026)
- Requires `c975l/core-bundle` ^1.83.0 (31/10/2026)

## v2.16.6

Delivery time in the product graph

- `ProductSnippetBuilder`: offers' `shippingDetails` carry a `deliveryTime` from `shop-handling-days` and `shop-transit-days` (31/10/2026)
- `ProductSnippetBuilder`: Product node no longer publishes its slug as `sku` (31/10/2026)

## v2.16.5

Demo pictures copied through UiBundle's DemoFixtureMediaCopier

- `ShopDemoFixtureProvider`: pictures copied through UiBundle's `DemoFixtureMediaCopier`, its own copy removed (30/10/2026)
- Requires `c975l/core-bundle` ^1.81.3 (30/10/2026)

## v2.16.4

Account deletion listener declared by attribute

- `AccountDeletionSubscriber` listens through `#[AsEventListener]` (28/10/2026)

## v2.16.3

CI installs the latest lizard

- CI's lizard no longer pinned to 1.17.31 (25/10/2026)

## v2.16.2

Products' social posts in the product's language

- Requires `c975l/core-bundle` ^1.79 for `SocialContent::$locale` (25/10/2026)
- Products' social content carries the product's language (25/10/2026)

## v2.16.1

Products grid on UiBundle's picture grid tokens

- Products grid sized by UiBundle's `--card-grid-min` and `--card-grid-gap` (23/10/2026)
- Products' wider card from 1024px instead of 700px (23/10/2026)

## v2.16.0

Social column shared through UiBundle

- Requires `c975l/core-bundle` ^1.74 for UiBundle's `SocialStatusCrudTrait` (23/10/2026)
- Products' social column from UiBundle's `SocialStatusCrudTrait` (23/10/2026)
- Hidden and scheduled products left without a social badge (23/10/2026)
- Added `ProductSocialContentSource::SOURCE_TYPE` (23/10/2026)
- Guided project `shop-product` ends on the social column (23/10/2026)
- Removed `ProductRepository::findAvailableIds()` (23/10/2026)

## v2.15.1

Categories' Edit and Delete icons from the shared helper

- Requires `c975l/core-bundle` ^1.72.2 for `EasyAdminActionHelper::iconOnlyDefaults()` (21/10/2026)
- Categories' list uses `iconOnlyDefaults()` for EasyAdmin's Edit and Delete (21/10/2026)

## v2.15.0

Products listed on Google Merchant Center, one feed per language

- Requires `c975l/core-bundle` ^1.70.2 for the catalog's `language` (21/10/2026)
- Added `Product::$language`, set from the back-office and the catalog **Needs db update** (21/10/2026)
- Added the `shop_merchant_feed` route and `ProductMerchantFeed`, one feed per language (21/10/2026)
- Added `ProductImageUrlResolver`, shared by the JSON-LD and the feed (21/10/2026)
- Feed urls shown on the shop's index screen (21/10/2026)
- Test mode sets `noindex` on the shop, empties its sitemap and turns its feed off (21/10/2026)
- Guided project `shop-merchant-feed` and a product step for the language (21/10/2026)

## v2.14.4

Items' barcode taken from the catalog

- Requires `c975l/core-bundle` ^1.70.1 for the catalog's `gtin` (21/10/2026)
- `ProductCatalogWriter` writes the catalog item's `gtin`, the editor's kept when none is given (21/10/2026)

## v2.14.3

Custom actions left to EasyAdmin's own button classes

- Requires `easycorp/easyadmin-bundle` ^5.7, in line with the other c975L bundles (14/10/2026)
- Custom actions no longer add the `btn` classes EasyAdmin already sets (14/10/2026)

## v2.14.2

Basket statuses read and written through `BasketStatus`

- Requires `c975l/payment-bundle` ^6.20 for the `BasketStatus` enum (14/10/2026)
- Product affinities computed from `BasketStatus::SETTLED` baskets (14/10/2026)
- Demo orders created with `BasketStatus::Paid` (14/10/2026)

## v2.14.1

Empty categories kept out of the shop's lists and index

- Added `ProductCategoryService::findAllListed()`, the categories holding an available product (12/10/2026)
- Category selector, `shop_categories` block and sitemap list non-empty categories only (12/10/2026)
- `countCategories()` counts the listed categories only (12/10/2026)
- An empty category page is set to `noindex, follow` (12/10/2026)
- `c975l-shop-seo`, `c975l-shop-blocks` and `c975l-shop-catalog` skills mention the listed categories (12/10/2026)

## v2.14.0

Products browsable from a social post's draft

- `ProductSocialContentSource` implements `BrowsableSocialContentSourceInterface` (09/10/2026)
- Added a "Réseaux sociaux" column to the products' list, with SocialBundle only (09/10/2026)
- `Product::$user` and `ProductItem::$user` set to `ON DELETE SET NULL` **Needs db update** (09/10/2026)
- `c975l-shop-seo` skill mentions the browsable source and the social column (09/10/2026)

## v2.13.2

Bought-file copies folder set by a parameter

- Added the `c975l_shop.download_dir` parameter for the buyers' file copies (09/10/2026)
- A duplicated product's file is copied beside the original, whatever its folder (09/10/2026)
- `c975l-shop-checkout` skill mentions `c975l_shop.download_dir` (09/10/2026)

## v2.13.1

Shop stylesheet no longer centers every alert

- Removed the global `.alert` centering from the shop stylesheet (08/10/2026)

## v2.13.0

Products declared as posted to the shipping health check

- `ProductBasketItemProvider` implements PaymentBundle's `ShippingBasketItemProviderInterface` (07/10/2026)
- A shop selling only files or services ships no parcels (07/10/2026)
- Requires `c975l/payment-bundle` ^6.18, see its UPGRADE.md for `ShippingRateResolverInterface::exceeds()` (07/10/2026)
- `c975l-shop-checkout` skill mentions `shipsParcels()` (07/10/2026)

## v2.12.3

Shop listing and categories described in a full sentence

- Shop listing meta description falls back on a sentence naming the site (07/10/2026)
- Category without description gets a meta description naming it and the site (07/10/2026)
- Added the `text.meta_shop` and `text.meta_category` translations (07/10/2026)
- Added `ListingMetaDescriptionTest` (07/10/2026)
- `c975l-shop-seo` skill mentions both fallbacks (07/10/2026)

## v2.12.2

Product gallery images described by the product's title

- The product sheet gallery and the `ProductSlider` block pass the product's title as the slider's `fallbackAlt` (07/10/2026)
- Added `ProductGalleryAltTest` (07/10/2026)
- `c975l-shop-seo` skill mentions the gallery's `fallbackAlt` (07/10/2026)

## v2.12.1

An item written by the catalog follows its title and its text

- Catalog items rewrite their title on every write, slug kept, and their text when the catalog gives one, the editor's kept otherwise (06/10/2026)
- A new item's text is the catalog's `description`, its title for want of one, its other languages stored as translations (06/10/2026)
- Catalog descriptions in other languages stored as item translations (06/10/2026)
- `itemsWithFile()` reads each item's text back in every language (06/10/2026)
- Requires `c975l/core-bundle` ^1.56 (06/10/2026)

## v2.12.0

A catalog writes its products into the shop

- New `ProductCatalogWriter`, the shop's side of UiBundle's `ProductCatalogWriterInterface` (06/10/2026)
- `Product::$catalogKey` and `ProductItem::$catalogKey` **Needs db update** (06/10/2026)
- `ProductItemRepository::findWithFile()` (06/10/2026)
- `Product::$description` validated as required (06/10/2026)
- Guided product project walks the description, brand, related products and pictures (06/10/2026)
- Guided price, file and gift card value steps highlight their own field (06/10/2026)
- Recycle bin project label matches its task (06/10/2026)
- Guided steps mention the book catalog and the shop page translation (06/10/2026)
- Requires `c975l/core-bundle` ^1.55 (06/10/2026)

## v2.11.3

Plain description textareas opt in to Donovan

- `data-ai-rephrase` marker on the shop intro, item description and item translation textareas (03/10/2026)

## v2.11.2

Structured data encoded through UiBundle

- Breadcrumb, item list, encoding and plain text delegated to UiBundle's `JsonLdBuilder` (28/09/2026)
- Requires `c975l/core-bundle` ^1.47 (28/09/2026)

## v2.11.1

The v2.11.0 heading matches its tag

- The v2.11.0 ChangeLog heading matches its tag (27/09/2026)

## v2.11.0

A member's shop data exported and erased with the account

- Stock alerts and download links in the member's data export (27/09/2026)
- An anonymized account's stock alerts deleted (27/09/2026)
- `c975l/core-bundle` required at ^1.45 (27/09/2026)

## v2.10.4

Prices read like every other price

- The product card's and the item's price take PaymentBundle's `price` class (26/09/2026)
- The product card's "Price" label takes PaymentBundle's `price-label` class (26/09/2026)
- `c975l/payment-bundle` required at ^6.11.1 (26/09/2026)

## v2.10.3

The demo seeds an order charged below its total

- The demo seeds a third order charged below its total (25/09/2026)
- The README opens on its bundle page, tutorials, block kinds and live demo with its back-office (25/09/2026)
- The license badge links to `main` (25/09/2026)
- Rector turns Symfony, Doctrine and Sensio annotations into attributes (25/09/2026)

## v2.10.2

CI sets up Python with actions/setup-python v6

- `actions/setup-python` bumped to v6 in the CI (25/09/2026)

## v2.10.1

The refine chevrons are written as CSS escapes

- The refine chevrons no longer render as a replacement glyph (24/09/2026)

## v2.10.0

A product can be kept as a template to draw new ones from

- Product templates, their actions and their guided project (23/09/2026) **Needs db migration** see [UPGRADE.md](UPGRADE.md)
- `ProductSocialContentSource` for SocialBundle (23/09/2026)
- No return policy is published for a window of zero (23/09/2026)
- `merchantReturnLink` is published absolute (23/09/2026)
- The shop's pages are cached in fragments (23/09/2026) [BC-Break]
- `c975l/core-bundle` is required at `^1.33.0` (23/09/2026)

## v2.9.0

A product the site search answers from is drawn as a card

- `ShopAiSearchCardProvider` draws a product the site search answered from as the shop's own card, with its basket button when it is sold as a single item (22/09/2026)
- `ProductRepository::findAvailableBySlugs()` reads those products with their pictures and items in one query (22/09/2026)
- `c975l/core-bundle` is required at `^1.32.0`, where `AiSearchCardProviderInterface` comes from (22/09/2026)

## v2.8.5

Product offers state the configured return window

- Offers state the return window of PaymentBundle's `shop-return-days` for `shop-shipping-country` (22/09/2026)
- No return policy is published without a window or a country (22/09/2026)
- A downloaded file is published as not returnable (22/09/2026)
- A downloaded file and a tier priced at zero publish a zero shipping rate (22/09/2026)
- Affinity pairs are no longer lost when two variants of one article share an order (22/09/2026)

## v2.8.4

The basket bar is placed by UiBundle's layout

- `Basket:Navbar` is placed by UiBundle's layout, no longer by the site's (21/09/2026) **See [UPGRADE.md](UPGRADE.md)**
- Requires `c975l/core-bundle` `^1.31.0`, the first layout placing it (21/09/2026)

## v2.8.3

PHP Mess Detector leaves the quality gate to phpcs and rector

- `phpmd.xml.dist` removed, with its `composer mess` script and its CI step (12/09/2026)
- `phpcs.xml.dist` forbids `var_dump`, `print_r`, `debug_zval_dump`, `debug_print_backtrace`, `exit`, `die` and `eval()` (12/09/2026)
- `phpcs.xml.dist` reports an empty catch block and a `count()` in a loop condition (12/09/2026)
- `rector.php` adds the dead code set (12/09/2026)
- Redundant `null` arguments and casts the dead code set reports are gone (12/09/2026)
- The guided project of the recycle bin, `shop-trash` at 8070 (12/09/2026)
- Every guided project carries a narration of its own (12/09/2026)
- The test-mode toggle steps are checked against the path `#[AdminRoute]` declares (12/09/2026)
- A `Guided projects` section in the README (12/09/2026)

## v2.8.2

The health check probe announces itself under the shared agent

- `ProductJsonLdClient` sends the ecosystem's shared health-check User-Agent, as a class constant (12/09/2026)
- A test pins the agent substring `HealthCheck::isProbe()` looks for (12/09/2026)
- The translate project walks the variant translations (12/09/2026)
- The translate project names the categories screen on its last step (12/09/2026)
- The first variant fieldset of the language screen carries `data-shop-item-translations` (12/09/2026)
- A test checks every narration is written in every locale, menu rows included (12/09/2026)

## v2.8.1

Sort directions use SortDirection instead of deprecated strings

- Queries and `OrderBy` mappings use `\SortDirection` instead of `'ASC'`/`'DESC'` (11/09/2026)
- Requires `doctrine/orm` `^3.7` (11/09/2026)
- PHPStan and its deprecation rules move to `require-dev` (11/09/2026)
- The CI no longer installs PHPStan with setup-php (11/09/2026)
- The test suite fails on Doctrine deprecations (11/09/2026)

## v2.8.0

The shop and its catalogue in every language the site declares

- `/{_locale}/shop`, `/{_locale}/shop/products/{slug}` and `/{_locale}/shop/category/{slug}` join the bare urls (10/09/2026)
- The writing language keeps its bare urls (10/09/2026)
- The three shop screens answer in every declared language, translated or not (10/09/2026)
- `ShopTranslatedLocales` says which languages each screen answers in (10/09/2026)
- The shop controllers use CoreBundle's `LocalizedRouteNegotiator` (10/09/2026)
- `ShopLinkLocalizer` localises the shop's own links, anchor and query kept (10/09/2026)
- `ShopLinkLocalizer` matches the three shop screens, not the `/shop` prefix (10/09/2026)
- A category menu target declares its `locales` (10/09/2026)
- The language menu shows on the shop screens (10/09/2026)
- Products, categories, variants and the shop intro are translatable through `ShopTranslator` (10/09/2026)
- Slug, SKU, GTIN, brand, condition and invoice stay untranslated (10/09/2026)
- `ShopTranslator::translatedLocales()` names the languages a row is written in (10/09/2026)
- Products and categories gain a language screen, opened by the `?contenu=xx` tabs (10/09/2026)
- The product's language screen carries each variant's title and description (11/09/2026)
- A language screen field keeps the writing screen's type (10/09/2026)
- A language screen field holds the translation or the bracketed source (10/09/2026)
- Translations are stored on the flush saving the row (10/09/2026)
- A saved shop translation drops the shop blocks' cache (11/09/2026)
- `ShopTranslationPurgeListener` deletes a removed row's translations (10/09/2026)
- Translations are laid over rows on the front render paths only, never persisted (10/09/2026)
- A basket keeps its item names as they were when added (10/09/2026)
- Templates use `localized_path` instead of `path` (10/09/2026)
- `CatalogueCompletenessTest` checks every locale against the writing one (10/09/2026)
- Six block kinds declare their translatable texts (10/09/2026)
- The demo catalogue is seeded in every declared language (10/09/2026)
- The sitemap declares each screen once per language, with its `alternates` group (10/09/2026)
- `ShopPublicUrlResolver` builds the shop's public urls (10/09/2026)
- The breadcrumb and its `BreadcrumbList` follow the language being read (10/09/2026)
- The wishlist card and the "continue shopping" button follow the language being read (10/09/2026)
- The Products and Categories indexes gain a `Translate` action (10/09/2026)
- The `shop-translate` guided project walks through translating a product (10/09/2026)
- A duplicated product carries its translations, through CoreBundle's `TranslationCopier` (11/09/2026)
- Requires `c975l/core-bundle` `^1.28.0` (10/09/2026)

## v2.7.3

The product item text grows a step

- The product item row's font sizes go up a step (10/09/2026)

## v2.7.2

The shop's admin menu carries its icons

- The shop menu section gets its `fas fa-cart-shopping` icon (09/09/2026)
- The shop's public page link gets its `fas fa-store` icon (09/09/2026)
- The shop's public page link opens in a new tab (09/09/2026)
- `eslint.config.mjs` declares the `sessionStorage` global (09/09/2026)
- The README states the shop link leaves the admin in a new tab (09/09/2026)
- Added a `config/whatsnew.json` entry for the menu icons and the new tab (09/09/2026)

## v2.7.1

The back-in-stock unsubscribe url becomes a link

- The `back_in_stock` unsubscribe block moves from `text` to `html`, carrying an anchor (08/09/2026)
- A site already seeded must delete its `back_in_stock` rows and re-run `c975l:ui:email-templates:ensure` (08/09/2026)
- The checkout skill states the `html` unsubscribe block and the reseed it needs (08/09/2026)

## v2.7.0

Every file the shop declares is checked against the disk

- New `ShopFilesHealthCheckProvider` (kind `files-shop`), checking every declared picture and digital file against the disk (08/09/2026)
- A digital item is looked for outside `public/`, through the `directory` the parent provider now takes (08/09/2026)
- New `MediaRepository::findWithFilename()` (08/09/2026)
- New `ShopFilesHealthCheckProviderTest` (08/09/2026)
- `shop-integrity` loses its `#missing-files` row, `files-shop` covering it for every file rather than the sellable ones alone (08/09/2026)
- The three `label.health_check_shop_missing_files*` keys are dropped from the three locales (08/09/2026)
- `ShopIntegrityHealthCheckProvider` is now exhaustive, so the retired row leaves the dashboard on the next run (08/09/2026)
- `sass/_general.scss` is dropped, with the bare `div { text-align: left }` it forced on every page of the site (08/09/2026)
- `vich/uploader-bundle` moves to `^3.0` and `c975l/core-bundle` to `^1.25` (08/09/2026)

## v2.6.2

The CI runs phpmd and lizard

- The CI workflow runs `composer mess` and `composer lizard` (08/09/2026)
- `bin/ci.sh` installs `phpmd` and a pinned `lizard` (08/09/2026)

## v2.6.1

A product is dropped from its own sheet

- Requires `c975l/core-bundle` `^1.24`, which is where a check that never ran becomes a warning (07/09/2026)
- The product sheet carries the *move to trash* button (07/09/2026)
- `composer mess` names how many files PDepend could not parse (07/09/2026)
- `phpunit.xml.dist` fails on a notice as well (07/09/2026)
- `composer run -l` describes `rector`, `mess` and `lizard` (07/09/2026)
- `ShopIntegrityHealthCheckProviderTest` expects a warning on the check that throws (07/09/2026)

## v2.6.0

The shop's pages measure themselves, and a product says who it is for

- The title of a product card and of a recommendation row is set a notch larger (03/09/2026)
- Card and row titles carry the theme's title weight (04/09/2026)
- A recommendation row, the accent texts and the discount badge hold their contrast in dark mode (04/09/2026)
- **New `ShopSettings::$intro`**: the shop's index line, written on the *Shop page* screen (03/09/2026) **Needs `doctrine:migrations:diff` then `migrate`**
- The product sheet states the site's age warning for a product carrying an age (`Alert:AgeWarning`, config `site-age-warning`) (03/09/2026) **Needs `c975l/core-bundle` ^1.23.0**
- The shop index reads its title and its sentence from *Descriptions d'urls* over its own labels (03/09/2026)
- **New `Product::$age`**: a range typed on the product screen, published as the graph's `PeopleAudience` (03/09/2026) **Needs `doctrine:migrations:diff` then `migrate`**
- `ProductRepository::findAllSorted()` and `findByCategorySlug()` join `i.file` (03/09/2026)
- **New `ProductRepository::hasScheduled()`**: a catalogue holding a product still to be released renders its catalog blocks live (03/09/2026)
- **New `@c975LShop/layout.html.twig`**: the shop's pages drop the app's wrapper and each states its own `.section-wrap` (04/09/2026) **See [UPGRADE.md](UPGRADE.md)**
- A block composed on a shop page is no longer wrapped in a second `.section-wrap` (04/09/2026)
- The shop's own block kinds state their `.block-section` and their `.section-wrap` (04/09/2026)
- The *see more* button of the `shop_products` block is laid out on the page measure (04/09/2026)
- `Product::$age` only accepts the range the graph reads, refused by the form otherwise (04/09/2026)
- `Product::$age` refuses a range written backwards (04/09/2026)
- `Product::$age` travels with an export, an import and a duplication (04/09/2026)
- **New `validators.{en,fr,es}.xlf`**, holding `label.age_invalid` and `label.age_range_reversed` (04/09/2026)
- **New guided project `shop-index`**: four steps on the *Shop page* screen (04/09/2026)
- The guided product project says who the product is meant for (04/09/2026)
- The guided product project says what an item's weight decides (04/09/2026)

## v2.5.2

The basket bar is placed once by the site, and a price row is validated before it saves

- **A product item with no title, no description or no price no longer answers 500**: `ProductItem` carries `Assert\NotBlank` on `$title` and `$description`, `Assert\NotNull` on `$price`, and `Product::$items` carries `Assert\Valid` (01/09/2026)
- Requires `c975l/core-bundle` `^1.21`, which is where `DemoFixtureLinkerInterface` arrives (02/09/2026)
- Requires `c975l/payment-bundle` `^6.7`, which is where `Basket:Navbar` and the `set_timezone` route arrive (02/09/2026)
- **New `ShopDemoOrderLinker`**: two paid orders written once the catalogue has been flushed, one posted and one for a service (see CoreBundle's `DemoFixtureLinkerInterface`) (01/09/2026)
- A demo order's total holds its lines alone, `Basket::getPayable()` adding the shipping (02/09/2026)
- **The basket bar is no longer emitted by the shop's pages** (02/09/2026) **See [UPGRADE.md](UPGRADE.md)**
- `Shop:NavbarBasket` is kept as a one-line wrapper around PaymentBundle's `Basket:Navbar` (02/09/2026)
- `TimezoneController` is dropped, PaymentBundle answering the `set_timezone` route (02/09/2026)
- The shop's index prints its own line above the blocks composed on it (02/09/2026)
- The menu entries and the guided steps carry a narration, shipped in `shop_narration.{en,fr}.xlf` (02/09/2026)
- The guided product project says the weight decides the parcel's price (02/09/2026)
- **New `NarrationCatalogueTest`**: every declared narration is shipped in both locales, and nothing is shipped undeclared (02/09/2026)

## v2.5.1

The shop says where its catalogue is, PaymentBundle no longer guessing

- Requires `c975l/payment-bundle` `^6.6` (31/08/2026)
- `ProductBasketItemProvider` implements PaymentBundle's `CatalogueBasketItemProviderInterface` (31/08/2026)
- The basket's "continue shopping" button is sent to the product listing (31/08/2026)
- `ProductRecommendationService::getTemplate()` names the basket's recommendations template (31/08/2026)
- The confirmation e-mail's download links carry the full URL rather than the raw token (31/08/2026)
- The checkout and seo skills cover the catalogue url and the recommendations template (31/08/2026)

## v2.5.0

Articles carry a shipping weight, and the graph prices it

- **New `ProductItem::$weight`**, the packed weight in whole grams, null on what the shop does not weigh (31/08/2026) **Needs db migration** see [UPGRADE.md](UPGRADE.md)
- `ProductBasketItemProvider` implements PaymentBundle's `WeighableBasketItemProviderInterface` (31/08/2026)
- A line weighs its article as many times as it was ordered (31/08/2026)
- A download, a service and a card sent by email weigh nothing (31/08/2026)
- An unweighed article counts as nothing rather than as zero (31/08/2026)
- The weight travels in the export and the import archives (31/08/2026)
- Duplicating a product carries the weight of its items (31/08/2026)
- New `label.weight` and `label.weight_help` in the three locales (31/08/2026)
- The JSON-LD publishes the rate the delivery grid charges for the item's own weight, and names the country it is priced for (31/08/2026) [BC-Break]
- No `shippingDetails` at all for an unweighed article, a shop naming no default country, or a silent grid (31/08/2026)
- Requires `c975l/payment-bundle` `^6.5` (31/08/2026)
- `ProductAffinity::$affinityScore` declares its default as a string, every `make:migration` regenerating the same `ALTER` (30/08/2026)
- The showcase slider leafs through the photographs of the first sample product, keyed `shop/<slug>` (31/08/2026)
- Failing those, the generic pool is rotated as before (31/08/2026)
- Requires `c975l/core-bundle` `^1.19.2` for `BlockFixtureMediaAttacher::placeholderImagesFor()` (31/08/2026)
- New `sass/block-thumbs.scss`, one silhouette per block kind (30/08/2026)
- `StylesheetProvider` hands those silhouettes to the back-office block picker (30/08/2026)
- `CalculateProductAffinityCommand`, `ProductImportProvider` and `ProductBasketItemProvider` split into smaller methods (30/08/2026)
- New `phpmd.xml.dist`, and `composer qa` runs `mess` and `lizard` (31/08/2026)
- The `mess` script prints the files PDepend could not parse (31/08/2026)
- `.codacy.yaml` excludes the repository root's own `public/`, `tests/` and `vendor/` (31/08/2026)
- One tile per block kind pictured in the README (31/08/2026)
- The four shop skills cover the weight, the shipping graph and the silhouettes (31/08/2026)
- PHPStan ignores the `phpDoc.parseError` PHPMD's `@SuppressWarnings` marker raises (31/08/2026)
- Added `tests/Command/CalculateProductAffinityCommandTest.php` and `tests/Service/StylesheetProviderTest.php` (30/08/2026)

## v2.4.0

The published switch is turned round into hidden

- `Product::$isPublished` and `ProductItem::$isPublished` become `hidden`, `isHidden()`/`setHidden()` replacing `isPublished()`/`setIsPublished()` (30/08/2026) [BC-Break] **Needs db migration** see [UPGRADE.md](UPGRADE.md)
- `Product::getPublishedItems()` becomes `getVisibleItems()`, `product.visibleItems` in Twig (30/08/2026) [BC-Break]
- `ProductRepository::findOnePublishedBySlug()` becomes `findOneVisibleBySlug()` (30/08/2026) [BC-Break]
- A new product starts hidden, the column defaulting to false so an existing catalogue stays online (30/08/2026)
- The sheet of a hidden product answers 404, the recycle bin still answering 410 (30/08/2026)
- A hidden product leaves the listings, the search, the recommendations, the blocks, the basket, the stock alerts and the sitemap (30/08/2026)
- A hidden item leaves the sheet, the offers of the structured data and the basket (30/08/2026)
- `hidden` replaces `isPublished` in the export archives (30/08/2026)
- An archive carrying `isPublished` is imported the same way (30/08/2026)
- `label.hidden`, `text.hidden` and `label.product_item_hidden_help` replace their published counterparts in the three locales (30/08/2026)
- The guided project points at `#Product_hidden`, its two step keys renamed (30/08/2026)
- The guided step announcing the save no longer says the sheet goes online published (30/08/2026)
- The comments, the README and the three shop skills say "hidden" where they said "draft", and tell the switch apart from the recycle bin (30/08/2026)
- The products and the categories screens carry their own EasyAdmin labels, the class name showing otherwise (30/08/2026)
- `ShopDemoFixtureProvider` seeds a product with the pictures a site declares for it, keyed `shop/<slug>` (28/08/2026)
- Each seeded picture carries its `position`, the order the sheet's slider leafs through them (28/08/2026)
- Failing a declared picture, the generic pool is rotated as before (28/08/2026)
- Requires `c975l/core-bundle` `^1.19` (28/08/2026)
- Added `tests/Repository/ProductRepositoryTest.php` and `tests/Management/ShopSitemapProviderTest.php` (30/08/2026)

## v2.3.0

A demo site is handed the very catalog the showcase renders

- "Export selection" now leads the products' and the categories' batch bars, delete reading last (28/08/2026)
- New `ShopSampleCatalog`, the made-up catalog held once as plain data: six products over three categories (28/08/2026)
- New `ShopDemoFixtureProvider`, implementing `DemoFixtureProviderInterface` for a demo site's own loader (28/08/2026)
- The demo fixtures yield the categories and the products only, leaving a site's own shop content alone (28/08/2026)
- Media are seeded from a temporary copy of the site's placeholders, never the placeholders themselves (28/08/2026)
- The copy is handed to VichUploader as a `ReplacingFile`, a plain `File` being silently ignored (28/08/2026)
- Each sample product carries a written-down creation date (28/08/2026)
- `ProductListener` and `ProductItemListener` only stamp a creation date on an entity carrying none (28/08/2026)
- `ShopShowcaseProvider` reads its stand-ins off `ShopSampleCatalog` instead of numbering them (28/08/2026)
- The `label.shop_showcase_product_*`, `_category_*` and `_item_*` keys are replaced by `label.shop_sample_*` ones (28/08/2026)
- Requires `c975l/core-bundle` `^1.18` for `DemoFixtureProviderInterface` (28/08/2026)
- The `c975l-shop-catalog` and `c975l-shop-blocks` skills cover the sample catalog (28/08/2026)
- Added `tests/Listener/ProductCreationDateTest.php`, `tests/Service/ShopSampleCatalogTest.php` and `tests/Service/ShopDemoFixtureProviderTest.php` (28/08/2026)

## v2.2.1

Logo modified

## v2.2.0

The shop pages its listing without KnpPaginatorBundle

- `ShopService::findAllProductsPaginated()` and `ProductService::findAllPaginated()` return UiBundle's `Pagination` (25/08/2026) [BC-Break]
- `knplabs/knp-paginator-bundle` leaves the requirements (25/08/2026) [BC-Break]
- `composer.json` requires `c975l/core-bundle` `^1.17.2`, the version naming `Paginator` (25/08/2026) [BC-Break]
- The listing's templates are untouched, `Pagination` answering the figures and the url they read (25/08/2026)
- `UPGRADE.md` states the type the two services return now (25/08/2026)
- Every structured data block is printed with `raw`: stored in a variable first, the graph lost the function's own `is_safe` marking and was served escaped, which no parser reads (25/08/2026)

## v2.1.3

The favorite heart is left off a card standing for no stored product

- `Product.html.twig` draws the favorite button only on a product carrying an id (24/08/2026)
- `ShopShowcaseProvider` states why its stand-ins go without one (24/08/2026)

## v2.1.2

UPGRADE.md entries are filed under the version they shipped in

- `UPGRADE.md` names the pending section `### v2.1.1` rather than `### Unreleased` (24/08/2026)
- `UPGRADE.md` files the entries shipped in v2.0.0 under one `### v2.0.0` heading (24/08/2026)

## v2.1.1

The affinity score is held as the number it is read back as

- `ProductAffinity::$affinityScore` is mapped `Types::FLOAT` rather than `decimal(5, 2)` (24/08/2026)
- `doctrine:schema:validate` no longer reports the mapping as invalid (24/08/2026)
- `UPGRADE.md` states the migration the column change asks for (24/08/2026)

## v2.1.0

Weekly integrity checks on the catalogue and the deliveries

- Added `ShopIntegrityHealthCheckProvider`, four weekly checks under the `shop-integrity` kind (24/08/2026)
- They report a paid order whose files were never copied nor sent, a file on sale missing from the server, an article ordered past its stock, and an article on sale for nothing (24/08/2026)
- The free-article check is a warning, and skips itself on a catalogue giving away more than it sells (24/08/2026)
- Each check is guarded on its own, `HealthCheckRunner` dropping every row of a provider that throws (24/08/2026)
- Orders are read no further back than a download link lives, and one settled within the hour is left alone (24/08/2026)
- Added `ShopIntegrityHealthCheckAdviceProvider`, listing the articles and the orders behind each count, one link apiece (24/08/2026)
- Added `ProductItemRepository::findSellable()` and `ProductItemDownloadRepository::findDeliveredBasketIds()` (24/08/2026)
- Added the `label.health_check_shop_*` and `label.health_check_advice_shop_*` keys to the `shop` catalogs (24/08/2026)
- Requires `c975l/payment-bundle` `^6.2`, which `BasketRepository::findOrdersSince()` comes from (24/08/2026)
- Requires `c975l/core-bundle` `^1.16`, which `ui_reviews_section()` comes from (24/08/2026)
- The product sheet's reviews are drawn by `ui_reviews_section()`, cached with the sheet's blocks (24/08/2026)
- The product sheet's gallery is capped at 420px and centred (24/08/2026)
- An item's fields no longer carry a `placeholder`, their label saying what is asked (`ProductItemType`) (24/08/2026)

## v2.0.0

Extract checkout, crowdfunding and lottery into their own bundles

- Collapsed to one line the stacked comments of `ProductItemDownloadMessageHandler`, `ProductReviewVerifier` and `ProductSnippetBuilder` (24/08/2026)
- A limited quantity now reads as three states, `limitedQuantity` defaulting to null instead of 0 (23/08/2026)
- Added `label.out_of_stock` and `label.limited_quantity_help` to the `shop` catalogs (23/08/2026)
- Dropped `label.limited_quantity_reached` from the `shop` catalogs, left behind by the crowdfunding move (23/08/2026)
- `findPending()` leaves out the alerts whose item is not buyable again, which used to fill the batch run after run (23/08/2026)
- The price bands are cut from the highest "from" price, the one the filter compares them against (23/08/2026)
- `blocks/Products.html.twig` no longer emits a second `id="products"` (23/08/2026)
- `ProductDuplicator` carries the gift-card value, text and scratch panel over to the copy (23/08/2026)
- `ProductItemStockAlertController` arms the anti-bot timer before the render, a correction after a typo no longer being read as a bot (23/08/2026)
- `onBasketPaid()` reads the download flag and the gift-card amount off the frozen basket, not off the live catalogue (23/08/2026)
- `ProductSnippetBuilder` encodes with `JSON_INVALID_UTF8_SUBSTITUTE`, a stray byte no longer emptying a sheet's structured data (23/08/2026)
- The shop's range caption counts what has been shown, not what the current page holds (23/08/2026)
- A visitor can ask to be told when a sold-out item is back, the address kept against the item and dropped by the link its own email carries (23/08/2026)
- Added `ProductItemStockAlert`, its repository and `ProductItemStockAlertService` (23/08/2026)
- Added `c975l:shop:stock-alerts:send`, scheduled hourly by `ShopMaintenanceTaskProvider` and bounded by `--limit` (23/08/2026)
- Added `ShopEmailTemplateProvider`, this bundle's first, declaring the `back_in_stock` template in the three locales (23/08/2026)
- `AddButton.html.twig` offers the subscription only where the stock ran out, never where the item was withdrawn (23/08/2026)
- `ProductStateServiceInterface` gains `isItemAvailable()` and `isItemSoldOut()`, the rule its card, its button and the alerts now share (23/08/2026)
- `c975LShopBundle` declares the `shop_stock_alert` rate limiter, so the public route is never served unlimited (23/08/2026)
- `composer.json` requires `symfony/rate-limiter` `^8.1`, now read directly (23/08/2026)
- Added `public/icons/bell.svg` (23/08/2026)
- Added `label.back_in_stock_*`, `label.stock_alert_*` and `text.stock_alert_*` to the `shop` catalogs (23/08/2026)
- Added `shop_item_sold_out()`, so the add button reads the rule rather than comparing the two columns itself (23/08/2026)
- Added `tests/Service/ProductItemStockAlertServiceTest.php`, `tests/Controller/ProductItemStockAlertControllerTest.php` and `tests/Email/ShopEmailTemplateProviderTest.php`, and extended `ProductStateServiceTest` (23/08/2026)
- `UPGRADE.md` states the new table (23/08/2026)
- Added a `config/whatsnew.json` entry for the back-in-stock alert (23/08/2026)
- A product's sheet shows the reviews buyers left on it, and the link to leave one - gated on `ui-enable-reviews`, before the recommendations that send the reader elsewhere (23/08/2026)
- Added `ProductReviewVerifier`: a review is marked verified when its address paid for one of the product's items, asked of `Basket::holdsItem()` so how an order stores its lines stays PaymentBundle's business (23/08/2026)
- `ProductCrudController::deletePermanently()` drops a product's reviews along with its ratings and the wishlists it was on (23/08/2026)
- Requires `c975l/core-bundle` ^1.15, which is where the reviews live (23/08/2026)
- Requires `c975l/payment-bundle` ^6.1, for the orders a verified review is checked against (23/08/2026)
- The five public pages no longer set an hour of browser cache of their own (23/08/2026)
- `ProductBasketItemProvider` reads an order's stored lines with defaults: one placed before this bundle knew about services or files no longer breaks what displays it (23/08/2026)
- The download email is sent through `BasketEmailSender`, so it is written in the language the order was placed in (23/08/2026)
- Added `giftCardText` and `giftCardScratch` to `Product`, and `Product::isGiftCard()` answering off its items (23/08/2026)
- The product form gained a `Gift card` fieldset, and the export/import carry the two fields (23/08/2026)
- `ProductBasketItemProvider` copies the visual onto the basket and hands it to `GiftCardService::issue()` as a `GiftCardDesign` (23/08/2026)
- Added the `shop_gift_cards` block kind, its `GiftCardsBlockType`, its template and its showcase (23/08/2026)
- Added `ShopBlockExtension::getGiftCards()` and the `shop_block_gift_cards()` Twig function (23/08/2026)
- `ShopBlockCacheTagProvider` drops the new kind under the catalog tag, a card being a product (23/08/2026)
- Added `sass/_gift-cards.scss`, the offer laid out around PaymentBundle's own card (23/08/2026)
- Added `label.gift_card_design`, `label.gift_card_design_help`, `label.gift_card_text`, `label.gift_card_text_help`, `label.gift_card_scratch`, `label.gift_card_scratch_help`, `label.block_gift_cards`, `label.block_gift_cards_description`, `label.block_max_gift_cards` and `label.shop_showcase_gift_card_text` to the `shop` catalogs (23/08/2026)
- Extended `ProductGiftCardTest`, `ShopBlockExtensionTest`, `BlockTypesTest`, `ShopBlockCacheTagProviderTest` and `ShopShowcaseProviderTest` (23/08/2026)
- README and the `c975l-shop-checkout`, `c975l-shop-blocks` and `c975l-shop-catalog` skills state the visual and the block that sells it (23/08/2026)
- Added `tests/Template/TwigSyntaxTest.php`, guarding against the "for ... if" modifier Twig 3 dropped (23/08/2026)
- `UPGRADE.md` states the two new columns of `shop_product` (23/08/2026)
- The terms page reads `legal_document_html()`, so it serves the version the site customized rather than the model as shipped (23/08/2026) [BC-Break]
- The terms are offered as a file through CoreBundle's own `ui_legal_document_pdf`, which works whether SiteBundle is installed or not (23/08/2026)
- Added `label.terms_of_sales_pdf` to the `shop` catalogs (23/08/2026)
- `composer.json` requires `c975l/core-bundle` `^1.15`, the version naming `PdfGeneratorInterface` (23/08/2026) [BC-Break]
- Added a `config/whatsnew.json` entry for the gift card visuals (23/08/2026)
- `c975l/core-bundle` raised to `^1.14`, `ShopShortcutProvider` reading `CATEGORY_TOGGLE` (22/08/2026)
- The customer area hands out only the copies the delivery made, never a fresh one, so a bought file lives exactly as long as its email says (22/08/2026)
- `ProductItemDownloadServiceInterface::liveTokensByItem()` becomes `liveByItem()`, returning the rows rather than their tokens (22/08/2026) [BC-Break]
- A download handed to the customer area carries its expiry date (22/08/2026)
- One case added to `tests/Service/ProductBasketDownloadProviderTest.php` (22/08/2026)
- Collapsed to one line the two-line comments of the sources this lot adds (22/08/2026)
- The five `// @param` slips are written as the docblocks the rest of the bundle carries (22/08/2026)
- `Product::getItems()` and `getMedias()` carry the `Collection<int, ...>` their siblings do (22/08/2026)
- Added an import case on an archive naming no limited quantity (22/08/2026)
- README and the seo skill state the `ItemList` the shop's index and a category page publish (22/08/2026)
- README and the checkout skill state that `Shop:TestMode` speaks for the catalog alone (22/08/2026)
- The checkout skill states `liveTokensByItem()` and names PaymentBundle's own skills (22/08/2026)
- `Shop:TestMode` no longer calls PaymentBundle's banner (22/08/2026)
- Removed `sass/_typography.scss`, its `.delete-link` rule moved to PaymentBundle (22/08/2026)
- `.shop-counters-separator` reads on `--shop-text-muted` (22/08/2026)
- `Shop:NavbarBasket` drops the `icon` attribute of the basket button (22/08/2026)
- `ProductBasketItemProvider` writes the tax held in a line's price, through PaymentBundle's `VatCalculator::included()` (22/08/2026)
- Added a case to `ProductBasketItemProviderTest` (22/08/2026)
- Importing an item without a limited quantity brings it back on sale, no longer as out of stock (22/08/2026)
- A category's JSON-LD lists the products the page shows, drafts and trashed ones left out (22/08/2026)
- `ProductItemDownloadServiceInterface::liveTokensByItem()` replaces `ProductBasketDownloadProvider`'s private one (22/08/2026)
- `ProductItemDownloadService::recordDownloaded()` guards against a basket already gone (22/08/2026)
- Moved the reuse cases of `ProductBasketDownloadProviderTest` to `ProductItemDownloadServiceTest` (22/08/2026)
- Aligned `.codacy.yaml`, `.stylelintrc.json` and `bin/ci.sh` on CoreBundle's (22/08/2026)
- Added `eslint.config.mjs` and `.markdownlint.json`, the two lint configurations CoreBundle carries (22/08/2026)
- Rector caches in `.rector.cache` inside the repository, no longer in the directory shared by every repo - `composer rector` drops `--clear-cache` (22/08/2026)
- The dist archive drops every dev-only file, `/tests`, `/bin` and the tool configurations included (22/08/2026)
- `phpstan.dist.neon` carries the shared `trait.unused` ignore (22/08/2026)
- Added the `audit-deps` description to `scripts-descriptions` (22/08/2026)
- A product item can be sold as a gift card, `ProductItem::$giftCardValue` carrying its face value (22/08/2026) **Needs db migration** see [UPGRADE.md](UPGRADE.md)
- A paid gift card item issues one card per unit bought, through PaymentBundle's `GiftCardService` (22/08/2026)
- Such an item carries `Basket::CONTENT_FLAG_GIFT_CARD` on top of how it is delivered (22/08/2026)
- A gift card value travels with a product export/import (22/08/2026)
- Added `label.gift_card_value` and its help text to the three `shop` catalogs (22/08/2026)
- Added `ProductGiftCardTest` (22/08/2026)
- Raised the `c975l/payment-bundle` requirement to `^6`, for `GiftCardService` (22/08/2026)
- `c975l/config-bundle`, `c975l/site-bundle` and `c975l/sharebuttons-bundle` are replaced by `c975l/core-bundle` (22/08/2026) [BC-Break]
- Added `WhatsNewProvider` and `config/whatsnew.json`, feeding the dashboard's what's new (22/08/2026)
- `Product` declares `\Stringable`, which its `__toString()` did not (22/08/2026)
- Rebuilt the stylesheets with `--no-charset`, the minified one carrying a BOM that drops the rule following it (22/08/2026)
- Translated to English the comments of `sass/_categories.scss` and `components/Product/Refine.html.twig` (22/08/2026)
- `ShopCacheInvalidationListener` matches the abstract `Media`, an item's picture and its bought file leaving the cached items table untouched (22/08/2026)
- Added `ProductJsonLdClientTest`, `ProductStructuredDataHealthCheckProviderTest`, `ShopCacheInvalidationListenerTest` and `ShopShowcaseProviderTest` (22/08/2026)
- Added `isPublished` to `ProductItem`, an item taken offline leaving the sheet, the graph and the basket (22/08/2026)
- Added `Product::getPublishedItems()`, `getItems()` still holding them all for the back-office (22/08/2026)
- A product export/import and `ProductDuplicator` carry `isPublished`, an archive written before the column coming back on sale (22/08/2026)
- `ProductRepository::findMaxItemPrice()` skips the items taken offline, which stretched the listing's price bands over prices nothing carried (22/08/2026)
- The breadcrumb is a wrapping row of levels, a chevron ending up alone at the start of a line on a phone (22/08/2026)
- Removed `<twig:c975LShop:Shop:ViewButton/>` from the product sheet and the category page, the breadcrumb saying it (22/08/2026)
- The rating and the favorite heart sit on one centred row on the product sheet (22/08/2026)
- "In stock" is only printed on a physical item (22/08/2026)
- The two stock colours are mixed with `--text`, unreadable in dark mode (22/08/2026)
- Added `Product::__toString()` (22/08/2026)
- The favorite heart moves onto the picture, opposite the badge, where it costs the card no row of its own - 24px back on a phone card (22/08/2026)
- `ProductCategory` and the new single-row `ShopSettings` carry blocks, so a category page and the shop's index are composed in the back-office (22/08/2026)
- Added `ShopSettingsCrudController`, the dashboard's "Shop page" screen, and its `MenuProvider` entry (22/08/2026)
- `ShopBlockOwnerResolver` and `ShopBlockEditUrlProvider` answer for the three owners, a block being draggable between them (22/08/2026)
- A category export/import now carries the blocks composed on its page (22/08/2026)
- Removed `<twig:c975LShop:Shop:Shipping/>` and `<twig:c975LShop:Shop:Footer/>`, their five labels and their `sass/_components.scss` rules - a block says it now (22/08/2026) [BC-Break]
- Added `ShopBlockOwnerResolverTest` (22/08/2026)
- README and the two shop skills state the three pages composed in the back-office, overriding a template no longer being the way (22/08/2026)
- Removed `<twig:c975LShop:Shop:Information/>`, the shop's welcome message, its two labels and its `.shop-information` rules - a block says it now (22/08/2026) [BC-Break]
- Added `ProductBasketDownloadProvider`, PaymentBundle's `BasketDownloadProviderInterface` (22/08/2026)
- Added a `productItemId` column to `ProductItemDownload` (22/08/2026)
- Added `getFileItems()` to `ProductItemDownloadService`, shared by the email handler and the customer area (22/08/2026)
- Added `ProductStructuredDataHealthCheckProvider` and `ProductJsonLdClient`, health check kind `product-json-ld` (22/08/2026)
- Added `tests/ConfigsJsonTest.php` (22/08/2026)
- Removed the 152 translation keys left by basket, lottery, crowdfunding and payment (22/08/2026)
- Normalised the six `.xlf` ids that were not derived from their key (22/08/2026)
- Removed `CardComponent` and `SliderComponent`, replaced by the `shop_product` and `shop_product_slider` block kinds (22/08/2026) [BC-Break]
- README states the three configuration keys the bundle declares, and documents `shop-favorites` (22/08/2026)
- `c975l-shop-seo` no longer lists the four status values `PaymentStatusProvider` carries (22/08/2026)
- The shop's index is written for a phone first, its filters folded into `<twig:c975LShop:Product:Refine/>` (21/08/2026)
- The panel opens by itself and carries the count of what narrows the listing whenever the visitor arrives on a filtered one (21/08/2026)
- Every filter says its name above itself instead of inside its first option, that option now reading "All": the name written in the option only disappeared the moment a value was picked (21/08/2026)
- The counters move from above the filters to just above the grid they count, where filtering visibly changes them (21/08/2026)
- The category selector drops its "select a category" option, which was never the selected one, and the category page hands it the category being read - it showed the whole shop while standing on a category (21/08/2026)
- `<twig:c975LShop:Product:Products/>` takes an `id`, the live search passing none: its results printed a second `id="products"` and a second "All our items" heading over the very listing of the page (21/08/2026)
- Removed `phpstan-baseline.neon`, as CoreBundle has none: what it hid is either fixed below or a motivated exception in `phpstan.dist.neon` (21/08/2026)
- `scoreByPrice()` guarded against a free product with `0 === $price` on a float, which a strict comparison never matches - the division it protects was reachable (21/08/2026)
- Removed the dead `0 === $maxPossibleScore` guard of `scoreByCoPurchase()`, its loop always running at least once (21/08/2026)
- `MediaService`, `ProductService`, `ProductItemService` and `ProductItemDownloadService` drop the magic finders for `find()` and `findOneBy()` (21/08/2026)
- `ProductCategoryController` no longer injects the service it never read, its route reading its entity through `#[MapEntity]` (21/08/2026)
- `ProductItemService` no longer injects the entity manager nor the media repository, neither being read (21/08/2026)
- `ProductItem::$currency` and `$vat` drop the null their NOT NULL columns never hold (21/08/2026)
- `ShopSitemapProvider` drops the `?? []` on two `findAll()`, which answer an array (21/08/2026)
- The product search says when it is searching: `<twig:c975LUi:Search:Busy/>` sits under its field, the same sign every live search of the bundles now gives (21/08/2026)
- `ProductBasketItemProvider::onBasketValidated()` returns `[]` (21/08/2026) [BC-Break]
- `ProductBasketItemProvider::onBasketPaid()` takes PaymentBundle's third `$checkoutData` argument (21/08/2026) [BC-Break]
- `ShopStatusProvider` no longer reports `testMode`, `ordersToShip`, `oldestOrderToShip` and `stalledPayments`, now carried by `PaymentStatusProvider` (21/08/2026) [BC-Break]
- The provider keeps its four catalog counts, which are its own (21/08/2026)
- `ShopShowcaseProvider` builds real `Product` and `ProductItem` stand-ins, the four product kinds of the showcase rendering instead of raising a `TypeError` (22/08/2026)
- `ProductSnippetBuilder` publishes `OfferShippingDetails` again, its file test reading the name rather than the empty placeholder every item carries (22/08/2026)
- `ProductCrudController::reorder()` writes the new slots by query on a read-only catalog, no longer restamping the modification date and the author of every product (22/08/2026)
- `ShopStatusProvider` counts the products carrying no description at all among the thin ones (22/08/2026)
- The same provider no longer counts the empty media of a new item as an image without alternative text (22/08/2026)
- `Media::getMimeType()` answers `video/ogg` for an `.ogv` file (22/08/2026)
- The category page lists the published products of its category, sorted by position, rather than its raw association (22/08/2026)
- `ShopBlockExtension` keys its per-request product cache on the naming too, a preview no longer handing its draft to a block that named it (22/08/2026)
- The per-purchase copy of a bought file moves from `public/downloads/` to `private/downloads/`, so the download route is the only way to it (21/08/2026)
- The route refuses an expired token itself (`ProductItemDownloadService::resolveFilePath()`), rather than relying on the nightly command having erased the copy (21/08/2026)
- A download is recorded once the response is built, and no longer for a copy that turned out to be missing (21/08/2026)
- `c975l:shop:downloads:delete` no longer waits for a link to have been clicked: a copy nobody ever opened stayed on the disk for good (21/08/2026)
- The same command drops the rows expired for more than 30 days, which nothing purged before, and delegates to the new `ProductItemDownloadServiceInterface::purgeExpired()` (21/08/2026)
- A link that ran out without ever being used no longer claims it was downloaded, and the contact button of `item_downloaded.html.twig` only shows where ContactFormBundle is installed (21/08/2026)
- Added `label.download_link_expired` and `text.download_link_expired` to the three `shop` catalogs (21/08/2026)
- Added `ProductItemDownloadServiceTest` and rewrote `ProductItemDownloadControllerTest` (21/08/2026)
- The catalogue joins the sync: products and categories are carried by "export sync all" and read back by the import button (20/08/2026)
- Added `ProductExportProvider`, `ProductImportProvider`, `ProductCategoryExportProvider` and `ProductCategoryImportProvider` (20/08/2026)
- A product travels whole: its pictures, its items with the files they are bought for, its blocks, its categories and its related products (20/08/2026)
- An imported file is laid back under the name it was served under, so a synced catalogue keeps its image urls (20/08/2026)
- Added an "export selection" action to the products and the categories indexes (20/08/2026)
- Added `action.export_selection` to the three `shop` catalogs (20/08/2026)
- Added `ProductExportProviderTest`, `ProductImportProviderTest`, `ProductCategoryExportProviderTest` and `ProductCategoryImportProviderTest` (20/08/2026)
- A basket is revalidated at checkout, before anything is numbered or charged (`ProductBasketItemProvider::validateCheckout()`, requires PaymentBundle's new contract method) (20/08/2026)
- A basket holding more of an item than is left no longer checks out, which `validateAddition()` alone could not see (20/08/2026)
- A product item carries a previous price, struck through beside its own with a discount badge on the card (20/08/2026)
- A previous price not above the price publishes nothing, on the card as in the graph (20/08/2026)
- The listing narrows on price, format and availability, through `?price=`, `?format=` and `?stock=` (20/08/2026)
- The price bands offered are cut from the catalogue's own dearest item (20/08/2026)
- A product sheet and a category page open with their breadcrumb and publish it as `BreadcrumbList` (20/08/2026)
- The products an editor picks for a product replace its calculated recommendations (20/08/2026)
- The graph carries the product's brand and each item's reference and barcode (20/08/2026)
- An item on offer publishes its previous price as a `ListPrice` price specification (20/08/2026)
- A duplicated product keeps its brand and previous prices, and takes neither reference nor barcode (20/08/2026)
- Added `Product::$brand` and `$relatedProducts`, `ProductItem::$priceBefore`, `$sku` and `$gtin`, which needs a migration (20/08/2026)
- Added `ShopBreadcrumbBuilder`, `ProductSnippetBuilder::buildBreadcrumb()` and `ProductRepository::findMaxItemPrice()` (20/08/2026)
- Added `ShopService::getFilters()` and `getPriceBrackets()` (20/08/2026)
- Added `ProductStateService::getItemPriceBefore()` and `getItemDiscount()`, and the Twig functions `shop_item_price_before()`, `shop_item_discount()`, `shop_breadcrumb()` and `shop_breadcrumb_json_ld()` (20/08/2026)
- Added `templates/components/Shop/Breadcrumb.html.twig` and `templates/components/Product/Filters.html.twig` (20/08/2026)
- `Product:Sort` takes the active filters, so reordering a listing no longer widens it (20/08/2026)
- Added `label.brand`, `label.breadcrumb`, `label.discount`, the six `label.filter*`, `label.gtin`, `label.price_before`, `label.related_products` and `label.sku`, with their help texts, to the three `shop` catalogs (20/08/2026)
- Added `ProductRecommendationServiceTest` (20/08/2026)
- The product sheet carries its customers' ratings, behind the new `shop-rating` setting, on by default (20/08/2026)
- `ProductCrudController::deletePermanently()` drops the ratings of the product it removes (20/08/2026)
- Added `ProductRatingTest` (20/08/2026)
- The basket bar drops the `black` class it passed to the view button, no such class existing in the stylesheets (20/08/2026)
- A product is a draft until it is published, out of the shop, of the search, of the sitemap and of the blocks naming it (20/08/2026)
- Deleting a product moves it to the recycle bin, its url answering 410 until it is restored or removed for good (20/08/2026) [BC-Break]
- Renaming a product redirects its old url to the new one, deleting it for good leaves a `gone` redirect behind (20/08/2026)
- A draft's sheet is read through the new `product_preview` route, uncached and admin-only (20/08/2026)
- A product is duplicated from its own page and from the index, with its pictures, its items and the blocks of its sheet - the copy is a draft (20/08/2026)
- The items of a draft or trashed product can no longer be added to a basket (20/08/2026)
- Added `Product::$isPublished` and `Product::$isDeleted`, which needs a migration (20/08/2026)
- Added `ProductDuplicator`, and the `duplicate`, `preview`, `trash`, `restore` and `deletePermanently` actions of the product crud (20/08/2026)
- Added `ProductRepository::findOnePublishedBySlug()`, `findNotDeleted()` and `findMaxPosition()` (20/08/2026)
- Added `action.delete_permanently`, `action.duplicate`, `action.move_to_trash`, `action.preview`, `action.restore`, `action.trash`, the three `confirm.*`, `flash.product_deleted_permanently`, `flash.product_duplicated`, `flash.product_restored`, `label.copy_suffix`, `label.preview_mode`, `label.published` and `text.published` to the three `shop` catalogs (20/08/2026)
- Removed `templates/components/Product/Icon.html.twig`, `bag-shopping.svg` and the `file-*.svg` icons (20/08/2026) [BC-Break]
- An open product item states its file format as a badge under its picture (20/08/2026)
- The add button of an open item sits on the left, the theme's auto margins no longer centering it (20/08/2026)
- Added `ProductStateService::getItemFileFormat()` and the Twig function `shop_item_file_format()` (20/08/2026)
- `Shop:TestMode` warns for the catalog alone and delegates the charge to `Basket:TestMode`, the two flags reading as two banners (20/08/2026)
- `label.test_mode` speaks of the orders, not of the charge (20/08/2026)
- Removed `label.secure_payments` from the three `shop` catalogs, PaymentBundle owning it (20/08/2026) [BC-Break]
- The product items no longer draw the basket count PaymentBundle's `Item:Quantity` carried, which only the basket page refreshed (20/08/2026)
- The basket bar takes the shop's own `--primary` band instead of the ecosystem's dark surface (20/08/2026)
- The basket bar publishes its height in `--bottom-bar-height`, what a site fixes to the bottom corners stepping over it (20/08/2026)
- The recommendations sit on a `--primary` band, each row taking the page's own ground back (20/08/2026)
- The recommendations wrap centered, so a row left alone at the end no longer hangs on the left (20/08/2026)
- Removed the continue shopping link from the recommendations header (20/08/2026)
- `ProductItemListener` and `ProductItemDownloadService` stamp their dates with a `DateTime`, the columns being mutable (20/08/2026)
- Removed the detail action from the product and category cruds (20/08/2026)
- Added the `viewOnSite` action to the product and category cruds (20/08/2026)
- Added `action.view_on_site` to the three `shop` catalogs (20/08/2026)
- The product items form declares the `shop` domain, and the slug and collection fields get their label (20/08/2026)
- Added `label.slug` to the three `shop` catalogs (20/08/2026)
- An editor hovering a product card, a category page or a section of a product sheet gets a button to the field or the object it stands for (20/08/2026)
- Added `ShopBlockEditUrlProvider`, `ShopEditUrlExtension`, the Twig functions `shop_product_edit_url()` and `shop_product_category_edit_url()`, and `ProductRepository::findByBlockIds()` (20/08/2026)
- Added `label.media` to the three `shop` catalogs (20/08/2026)
- Removed `templates/components/ProductItem/Quantity.html.twig` and `sass/_links.scss` (20/08/2026)
- Rebuilt the shop index and the product sheet, mobile first (20/08/2026)
- The pictures and the decision column of a product sheet part by `--section-space` when stacked (20/08/2026)
- Product cards state their category, excerpt, formats, price and availability badge (20/08/2026)
- Added `ProductStateService` and the Twig functions `shop_product_state()` and `shop_item_format()` (20/08/2026)
- The listing orders by `?order=newest|price_asc|price_desc` (20/08/2026)
- The listing grows on scroll instead of turning pages (20/08/2026)
- Raised the `c975l/core-bundle` floor to `^1.12.7`, which ships the `infiniteScroll` controller (20/08/2026)
- Added `label.load_more` to the three `shop` catalogs (20/08/2026)
- Added `ShopListingInfiniteScrollTest` (20/08/2026)
- The listing states its number of products and categories (20/08/2026)
- The product sheet lays the pictures beside the items from 900px up (20/08/2026)
- The items of a product sheet are rows, only one open at a time (20/08/2026)
- Recommendations are rows instead of cards (20/08/2026)
- The basket bar sits on the theme's inverse surface instead of the primary colour (20/08/2026)
- The delivery band and the product surfaces follow dark mode (20/08/2026)
- `findAllSorted()` joins the categories and the items (20/08/2026)
- Added `label.new`, `label.sold_out`, `label.coming_soon`, `label.from_price`, `label.in_stock` and the five `label.sort*` to the three `shop` catalogs (20/08/2026)
- The `shop_search` block carries an optional title (20/08/2026)
- Added the four `skills/c975l-shop-*` agent skills, shipped in the package (20/08/2026)
- Added `tests/SkillsTest.php`, checking what those skills quote against the sources (20/08/2026)
- Added `tests/Service/ProductStateServiceTest.php` (20/08/2026)
- Added `tests/Service/ShopServiceTest.php` (20/08/2026)
- The products index reorders by dragging its rows (20/08/2026)
- Added `tests/Controller/Management/ProductCrudControllerTest.php` (20/08/2026)
- Added `shop-test-mode` and the `config/configs.json` declaring it (20/08/2026)
- Added the shop test mode tile to the dashboard, toggling that entry (20/08/2026)
- `Shop:TestMode` reads `shop-test-mode` and `payment-test-mode` instead of the word "test" in the Stripe secret key (20/08/2026)
- `ShopStatusProvider` reports `testMode` (20/08/2026)
- Added `label.shop_test_mode_enable`, `label.shop_test_mode_disable` and the two `flash.shop_test_mode_*` to the three `shop` catalogs (20/08/2026)
- Added `translations/site_config.*.xlf`, carrying the label and the description of `shop-test-mode` (20/08/2026)
- The products and the categories export as SQL/CSV/JSON from their CRUD index (20/08/2026)
- Every product picture carries an `alt`, filled in from the back-office (20/08/2026) **Needs db migration** see [UPGRADE.md](UPGRADE.md)
- `ProductCategory` carries a `description`, the category page's own content and its meta description (20/08/2026) **Needs db migration** see [UPGRADE.md](UPGRADE.md)
- The category page states its own name as `h1`, without the shop's generic heading (20/08/2026)
- The delivery terms and a link to the return policy are on the product sheet, not only on the listings (20/08/2026)
- The first card of a listing loads eagerly, being the page's largest image (20/08/2026)
- Each offer publishes the shop's shipping rate and a link to its return policy (20/08/2026)
- `ShopStatusProvider` reports the sheets with no picture, a thin description, a picture with no `alt` and the categories with no description (20/08/2026)
- Added `tests/Entity/MediaTest.php` (20/08/2026)
- Added `/shop/terms-of-sales`, rendering UiBundle's model when SiteBundle holds no page for it (20/08/2026)
- Added `tests/Controller/ShopControllerTest.php` (20/08/2026)
- Each item's offer carries its own description and picture in the product's schema.org graph (20/08/2026)
- `ProductItem` carries an `itemCondition`, published in its offer for Google's merchant listings (20/08/2026)
- Declared the Symfony packages `src/` imports and core-bundle does not bring: `asset`, `form`, `framework-bundle`, `http-foundation`, `string`, `validator` (20/08/2026)
- Added `tests/Twig/ProductJsonLdExtensionTest.php` (20/08/2026)
- Added eight block kinds, putting the catalog on any page composed in the back-office (20/08/2026)
- Added `ShopBlockExtension`, resolving what those kinds show live at render time (20/08/2026)
- Added `ShopBlockChoices`, the product and category lists their forms pick from (20/08/2026)
- Added `ShopBlockCacheTagProvider` and `ShopCacheInvalidationListener`, so those kinds are cached and dropped on a catalog change (20/08/2026)
- `c975l:shop:affinity:calculate` now invalidates the blocks reading its scores, its bulk `DELETE` firing no Doctrine event (20/08/2026)
- Added `ShopShowcaseProvider`, rendering the eight kinds in a block showcase, on the placeholder media the hosting site already declares (20/08/2026)
- The product sheet's slider, buy table and recommendations step aside when the sheet holds the block taking each over (20/08/2026)
- Added `shop_block_sheet_kinds()`, naming every kind a sheet holds, its containers' slots included (20/08/2026)
- `ProductCrudController` declares the `shop_product` block context, offering the two sheet-only kinds there alone (20/08/2026)
- Added `ProductRepository::findByCategorySlug()` (20/08/2026)
- The products grid, the categories row and the recommendations take an optional title (20/08/2026)
- Added `tests/Form/Block/BlockTypesTest.php`, `tests/Service/ShopBlockCacheTagProviderTest.php`, `tests/Service/ShopBlockChoicesTest.php` and `tests/Twig/ShopBlockExtensionTest.php` (20/08/2026)
- One theme file per bundle, concatenated into a single request (19/08/2026)
- Removed `c975l:shop:sitemaps:create` and `templates/sitemap.xml.twig`, duplicating ConfigBundle's `c975l:sitemaps:create` (19/08/2026) [BC-Break]
- `Product` implements `HasBlocksInterface`, its sheet composed in the back-office with UiBundle's kinds (19/08/2026)
- Added `ShopBlockOwnerResolver`, so a block can be dragged from one product to another (19/08/2026)
- Added `ProductSnippetBuilder` and the `product_json_ld()` Twig function, publishing the product's schema.org graph with its `offers` (19/08/2026)
- Added `ShopBackupPathProvider`, declaring `public/medias/shop` and `private/medias/shop` (19/08/2026)
- Added `ShopStatusProvider`, reporting the orders left to ship and the payments never confirmed (19/08/2026)
- Added `LinkableRouteProvider`, so the shop and its categories are selectable as SiteBundle menu targets (19/08/2026)
- Added `UrlMetadataProvider`, declaring `/shop` (19/08/2026)
- `ShopSitemapProvider` carries a `title` and a `description` on its product and category urls, feeding the site's `llms.txt` (19/08/2026)
- Removed `config/configs.json`, whose fifteen entries are declared by ConfigBundle and PaymentBundle (19/08/2026) [BC-Break]
- Removed `templates/emails/`, whose layout and stylesheet no email referenced (19/08/2026)
- Removed the duplicate `label.all_our_items` and the unused `label.basket_paid` from the translations (19/08/2026)
- Added `tests/Management/ManagementTargetsTest.php` and `tests/Service/ProductSnippetBuilderTest.php` (19/08/2026)
- Added the `audit-deps` script and its CI step (19/08/2026)
- Composer's archive cache is carried from one CI run to the next (17/08/2026)
- The workflow runs on a push to main and on pull requests only, under a cancelling `concurrency` group (17/08/2026)
- Dropped `COMPOSER_TOKEN` from the setup-php step (17/08/2026)
- The workflow's `GITHUB_TOKEN` is pinned to `contents: read` rather than inheriting the repository's default write permissions: the checkout is the only step that reads it (17/08/2026)
- The Codacy token is declared on the job rather than on its own step, where the step's `if` could not read it: the condition was always false, so the coverage was never uploaded (17/08/2026)
- The templates state their page summary as `summarySocialNetwork`, the name both layouts read since UiBundle's was aligned on SiteBundle's (13/08/2026)
- The `Standard Symfony` step, absent from the workflow though `.php-cs-fixer.dist.php` was there, now runs in the CI (03/08/2026)
- Added the `qa` Composer script and its steps, which the CI workflow now calls (03/08/2026)
- Added `bin/ci.sh`, replaying the CI checks on dependencies freshly resolved from Packagist (03/08/2026)
- Added `scaffold/assets/styles/themes/shop.css`, this bundle's own tokens (01/08/2026)
- Added `ShopMaintenanceTaskProvider`, declaring `c975l:shop:downloads:delete` and `c975l:shop:affinity:calculate` so a site installing this bundle no longer lists them in its own schedule (01/08/2026)
- Raised the `c975l/config-bundle` requirement to `^5.16`, for `MaintenanceTaskProviderInterface` (01/08/2026)
- `php` is now required in `>=8.4` instead of `>=8.0` (30/07/2026) [BC-Break]
- The `symfony/*` requirements are now constrained to `^8.0` instead of `*` (30/07/2026) [BC-Break]
- The `symfony/ux-*` requirements are now constrained to `^3.3` instead of `*` (30/07/2026)
- The third-party requirements left in `*` are now bounded on their installed version (30/07/2026)
- The `c975l/*` requirements are now bounded on their major (30/07/2026)
- `Product::$user` and `ProductItem::$user` are now typed `c975L\ConfigBundle\Contract\UserInterface` instead of `App\Entity\User` (30/07/2026) [BC-Break]
- `UserTrait` now assigns the logged-in user only when it implements `c975L\ConfigBundle\Contract\UserInterface` (30/07/2026)
- `ProductItemDownloadMessageHandler` now calls `find()` instead of Doctrine's `findOneById()` magic finder, which Doctrine ORM will drop (30/07/2026)
- Added `.codacy.yaml` and `phpcs.xml.dist` (30/07/2026)
- Applied PSR-12 to the codebase (30/07/2026)
- Added `.php-cs-fixer.dist.php`, applying the Symfony coding standards (30/07/2026)
- Added `phpstan.dist.neon`, running the static analysis at level 5 (30/07/2026)
- Added `phpstan-baseline.neon`, freezing the errors that predate the analysis (30/07/2026)
- Added the `CI` GitHub Actions workflow, running PSR-12, the static analysis, the tests and the coverage upload (30/07/2026)
- The local Codacy CLI now runs `eslint@9.39.5` (30/07/2026)
- Removed the `site-url` config entry and its translations, now declared by ConfigBundle (29/07/2026) [BC-Break]
- Added `ShopSitemapProvider` (ConfigBundle's `SitemapProviderInterface`), so the shop/products/categories are declared in the site's `sitemap-index.xml` (26/07/2026)
- `c975l:shop:sitemaps:create` now takes its urls from `ShopSitemapProvider` instead of building them itself (26/07/2026)
- Added the Codacy grade badge to the README (30/07/2026)
- Index-page inline row actions (Edit/Delete/Detail) now show icon-only with the label as hover title, via ConfigBundle's `EasyAdminActionHelper::toIconOnly()` (16/07/2026)
- Removed dependency on SiteBundle, emails now use a self-contained layout (22/07/2026)
- Removed unused dependency on ShareButtonsBundle, added missing explicit dependency on UiBundle (22/07/2026)
- Extracted Basket/Payment/Stripe checkout into PaymentBundle, same table names, no data migration (22/07/2026)
- Extracted Crowdfunding/Lottery into CrowdfundingBundle, same table names, no data migration (22/07/2026)
- Added `ProductBasketItemProvider`, plugging products into PaymentBundle's basket (22/07/2026)
- Removed IsGranted[ROLE_ADMIN] to use the config value of ConfigBundle (07/06/2026)
- Made collections sortable by drag and drop (26/06/2026)
- Added prefix c975l: for each command (26/06/2026)
- Moved icons to their own folder (27/06/2026)
- Added a controller.sj to register stimulus controllers (27/06/2026)
- Updated Readme (27/06/2026)
- Replaced calls to Twig components c975LSite: by c975LUi: (27/06/2026)
- Suppressed media delete command as replaced by a Listener (28/06/2026)

## v1.12

- Removed shop dashboard and moved it to use the one of ConfigBundle (07/06/2026)
- Made use of new naming scheme of ConfigBundle (22/06/2026)

## v1.11.4

- Made the whole product card a link (07/06/2026)
- Added automatic slider display (07/06/2026)

## v1.11.3

- Corrected error for pagination parameter null value (06/06/2026)

## v1.11.2

- Corrected problem on invalid pagination parameter p value (06/06/2026)

## v1.11.1.2

- Added javascript copyrights (16/05/2026)

## v1.11.1.1

- Corrected missing translation (02/04/2026)

## v1.11.1

- Added javascript translations for javascript (02/04/2026)

## v1.11

- Removed height="auto" in Components calls (31/03/2026)
- Added title for sections (31/03/2026)

## v1.10.3

- Corrected findRandomProducts() (20/03/2026)

## v1.10.2

- Changed size for product/recommendation cards to have 2 aside in smartphone (20/03/2026)

## v1.10.1

- Added alphabetical order for categories in ProductCrudController (20/03/2026)
- Added recommended products on basket and product pages (20/03/2026)

## v1.10

- Added description to basket (20/03/2026)
- Changed style for Basket add/remove buttons (20/03/2026)
- Added categories select in shop (20/03/2026)
- Added category information and shop button to category display (20/03/2026)
- Renamed ProductSearch to ProductSearchComponent (20/03/2026)
- Conversion de ProductCategory to ManyToMany (20/03/2026) **Needs db migration** see [UPGRADE.md](UPGRADE.md)
- Split css in multiple files (20/03/2026)

## v1.9.6

- Added ProductSearch (19/03/2026)
- Added spanish translations (19/03/2026)

## v1.9.5

- Replaced linkToCrud by linkTo for EasyAdmin (17/03/2026)

## v1.9.4

- Corrected product queries (21/01/2026)

## v1.9.3

- Corrected missing ? in setter (18/01/2026)

## v1.9.2

- Corrected query for product (18/01/2026)

## v1.9.1

- Corrected ProductCrudController for availableAt property (18/01/2026)

## v1.9

- Replaced Vich\UploaderBundle\Mapping\Annotation by Vich\UploaderBundle\Mapping\Attribute (14/01/2026)
- Added product.availableAt property (18/01/2026)

## v1.8.4

- Corrected missing a in translation (17/11/2025)
- Corrected Lottery Draw Prize (17/11/2025)

## v1.8.3

- Corrected sitemap command for categories (20/10/2025)

## v1.8.2

- Removed category display on product page if null (10/10/2025)
- Corrected sitemap (10/10/2025)
- Removed text left for crowdfunding div (10/10/2025)

## v1.8.1

- Added ProductCategory to sitemaps (09/10/2025)

## v1.8

- Added ProductCategory entity to classify products (09/10/2025) **Needs migration**

## v1.7

- Replaced Symfony\Component\Routing\Annotation\Route by Symfony\Component\Routing\Attribute\Route (09/10/2025)

## v1.6.7

- Added description title to product (11/09/2025)
- Aligned to left the product description (11/09/2025)

## v1.6.6

- Removed paragraph tags linked to textarea in easyadmin (08/09/2025)

## v1.6.5

- Added style for crowdfunding div (08/09/2025)

## v1.6.4

- Added raw to button to allw html content (08/09/2025)

## v1.6.3

- Modified button under AmountAchieved when crowdfunding is not started or ended (01/08/2025)
- Added the possibility to upload a video for the lottery's draw (01/08/2025)

## v1.6.2

- Added Product:Card component (26/07/2025)
- Added Product:Button component (26/07/2025)

## v1.6.1

- Added a Slider component to be reused using product.medias (19/07/2025)

## v1.6

- Increased width for resized image and quality (19/07/2025)

## v1.5.1

- Added user's message to email and basket display (29/06/2025)
- Added possibility to flag a ProductItem as a service with no shipping (29/06/2025)

## v1.5

- Added message field on basket (29/06/2025)

## v1.4

- Added missing pagination for shop (26/06/2025)
- Modified default number of products to 12 (26/06/2025)

## v1.3.1

- Modified CTA button to allow other icon (09/06/2025)

## v1.3

- Added button cta for crowdfunding (06/06/2025)

## v1.2.1

- Corrected site name in Dashboard (29/05/2025)
- Added possibility to have html in counterpart (29/05/2025)
- Added help message at top form for Counterpart (29/05/2025)

## v1.2

- Corrected possibility when basket total is 0 (27/05/2025)

## v1.1.1

- Corrected label.add_news (27/05/2025)

## v1.1

- Corrected text alignment for lottery's prizes (27/05/2025)
- Emphasized limited quantity display (27/05/2025)
- Added possibility to add a YouTube video for crowdfunding (27/05/2025)

## v1.0.1

- Corrected english translations (23/05/2025)

## v1.0

- Added possibility of limitedQuantity = 0 (23/05/2025)
- Moved to production (23/05/2025)

## v0.31

- Added form to add News (23/05/2025)
- Added come back later + date on Counterpart button if crowdfunding not started (23/05/2025)

## v0.30.7

- Corrected DateImmutable (03/05/2025)
- Corrected email send for lottery tickets (03/05/2025)
- Corrected display for prizes (03/05/2025)

## v0.30.6.1

- Corrected shop.en.xlf (02/05/2025)

## v0.30.6

- Added styles (02/05/2025)
- Changed lottery prize descriptin to text (02/05/2025)
- Corrected persistence for Crowdfunding video (02/05/2025)

## v0.30.5

- Added number of the counterpart (02/05/2025)

## v0.30.4

- Modified files when crowdfunding has not started yet (02/05/2025)

## v0.30.3

- Replaced addPanel by addFieldset as deprecated (02/05/2025)

## v0.30.2

- Corrected limitedQUantity on productItems (26/04/2025)
- Added limitedQuantity on CrowdfundingCounterparts (26/04/2025)
- Added registration of orderedQuantity on productItems (26/04/2025)

## v0.30.1

- Replaced c975LEmail by c975LSite as c975LEmailBundle is abandonned (25/04/2025)

## v0.30

- Corrected generate lottery tickets for all avalailable lotteries of crowdfunding (25/04/2025)

## v0.29

- Added random suffle on lottery's tickets before draw (24/04/2025)
- Added missing translations (24/04/2025)
- Added limitedQuantity field to ProductItem (24/04/2025)
- Corrected limitedQuantity on ProductItem (24/04/2025)
- Added default position for Product/Crowdfunding (24/04/2025)
- Added missing fields for CrudController (24/04/2025)
- Added a Timezone "setter" in session to display hours correctly (24/04/2025)
- Added email send to lottery's winner (24/04/2025)
- Corrected quantity for lottery tickets when purchasing more thant one counterpart (24/04/2025)

## v0.28

- Removed toast (22/04/2025)
- Replaced Basket View button by including it in a fixed bottom navbar (22/04/2025)
- Added a test mode warning displayed message (22/04/2025)
- Corrected CrowdfundingContribor->name to allow null (23/04/2025)
- Updated README (23/04/2025)
- Added lottery system for Crowdfunding (23/04/2025)

## v0.27

- Added requiresShipping on Counterpart (20/04/2025)
- Corrected counterpart type to crowdfunding (20/04/2025)
- Added Item type in place of Digital (20/04/2025)
- Added default text for customizable parts (20/04/2025)
- Changed basket digital to contentFlag to allow more possibilities (20/04/2025)
- Finished system of crowdfunding contribution (20/04/2025)
- Added limitedQuantity on ProductItem (21/04/2025)
- Split shipped in two for tiems and counterparts (21/04/2025)

## v0.26

- Finished backoffice management of Crowdfunding (16/04/2025)
- Set CrowdfundingVideo as a collection (16/04/2025)

## v0.25

- Updated MediaDeleteCommand (16/04/2025)
- - Finished corrections for Shop items (16/04/2025)

## v0.24

- Corrected relations in entities (15/04/2025)
- Added relation Counterpart -> Contributor (15/04/2025)
- Renamed parts of ProductItems to items as strategy has changed to use a type of items (15/04/2025)

## v0.23

- Removed tables for media/file and made use of only one (11/04/2025)
- Added EasyAdmin CRUD controllers for crowdfundings (11/04/2025)
- Made use of a ShopMediaNamer (11/04/2025)
- Removed MediaTrait and use of VichUploader to resize image (11/04/2025)

## v0.22

- Added amount to CrowdfundingContributor (10/04/2025)
- Added CrowdfundingVideo (10/04/2025)
- Renamed CrowdfundingCounterpart quantityAvailable -> limitedQuantity (10/04/2025)
- Renamed CrowdfundingCounterpart quantityTaken -> orderedQuantity (10/04/2025)
- Finished frontend design for crowdfunding (10/04/2025)

## v0.21

- Added beginDate for Crowdfunding (09/04/2025)
- Added styles for Crowdfunding (09/04/2025)

## v0.20.2

- Corrected product.media that was not anymore an integer (06/04/2025)

## v0.20.1

- Corrected displayed size of download files (06/04/2025)
- Added basket icon where quantity is set (06/04/2025)
- Made use of format_currency (06/04/2025)
- Added quantity purchased in readonly basket (06/04/2025)

## v0.20

- Added Crowdfunding structure (05/04/2025)

## v0.19.4

- Corrected errors on namespace (05/04/2025)

## v0.19.3

- Added no products information (05/04/2025)
- Removed basket button if no products (05/04/2025)
- Added copyright (05/04/2025)

## v0.19.2

- Modified Delivery component to delete date as redundant with above information (05/04/2025)

## v0.19.1

- Updated Readme (05/04/2025)
- Added Track order steps even if not done to give information to user (05/04/2025)

## v0.19

- Corrected DownloadLinks (04/04/2025)
- Added desactivation of + button in basket when digital product as it has no sense (04/04/2025)
- Added join on queries to optimize them (04/04/2025)
- Enhanced basket AddRemoveButtons (04/04/2025)
- Added slug for productItem (04/04/2025)

## v0.18

- Added checkboxes for Terms of use/Terms of sales (03/04/2025)
- Moved back sending email to BasketService->paid() to avoid webhook not reached (03/04/2025)
- Added file size for download items, to indicate in emails (03/04/2025)
- Added ProductItem slug to downloaded filename to make it more clear (03/04/2025)
- Added file size to download email (03/04/2025)
- Added action to send email when physical products are sent (03/04/2025)
- Removed Basket paymentIdentifier (03/04/2025)
- Added Basket shipped/downloaded datetime (03/04/2025)
- Added securityToken for Basket, to be used in url, to avoid basket visibility with only its number (03/04/2025)

## v0.17.1

- Removed \ in Twig component as deprecated (02/04/2025)
- Added Email if Stripe error (02/04/2025)

## v0.17

- Corrected missing root link for sitemap (02/04/2025)
- Corrected Update of Product (02/04/2025)
- Removed use of StripeVersion (02/04/2025)
- Moved ApiKey to bundle.yaml (02/04/2025)
- Added Webhook support (02/04/2025)
- Removed unsued Payment fields (02/04/2025)
- Added Payment->stripeMethod (02/04/2025)
- Added link to Stripe payment from dashboard (02/04/2025)

## v0.16.1

- Added customer_email sent to StripeCheckout (02/04/2025)
- Made use of Messenger for confirmation order email (02/04/2025)
- Corrected basket not updated after payment and emails not sent (02/04/2025)
- Added forced download for productItemDownload (02/04/2025)

## v0.16

- Added intermediate step before basket validation (01/04/2025)
- Removed empty/validated basket templates and added functionnality in display one (01/04/2025)
- Added crontab to delete unvalidated baskets after 14 days (01/04/2025)
- Corrected user to null in Product (and sub entites) when adding to basket (01/04/2025)
- Added Command for creating sitemap (01/04/2025)

## v0.15.1

- Corrected display of product item file icon (29/03/2025)

## v0.15

- Corrected social for product (29/03/2025)
- Corrected differents texts + presentation (29/03/2025)
- Added esponse for item already downloaded (29/03/2025)
- Removed discouraged uses  (29/03/2025)
- Changed isNumeric to isDigital and transformed it to have 3 possible states (29/03/2025)
- Added Command to update position por Products, Items and Medias (29/03/2025)
- Added icon on ProductItemMedia (29/03/2025)

## v0.14.1

- Corrected template name (28/03/2025)

## v0.14

- Corrected email for download (28/03/2025)
- Added Command to remove download files (28/03/2025)

## v0.13

- Transformed productItem->file as a VichUploadable File (28/03/2025)
- Added file download after purchase (28/03/2025)

## v0.12

- Added image for ProductItem (27/03/2025)
- Added position for Product (27/03/2025)
- Added position for ProductItem (27/03/2025)
- Added position for ProductMedia (27/03/2025)
- Added display of id in shop management (27/03/2025)
- Added name field for basket (27/03/2025)
- Corrected display images on basket + email (27/03/2025)
- Added possibility to delete Basket/Payment for Admin (27/03/2025)
- Added links Payment <-> Basket (27/03/2025)
- Added buttons to filter Baskets (27/03/2025)
- Renamed ImageTrait to MediaTrait, more consistent (27/03/2025)

## v0.11

- Changed basket number format  (24/03/2025)
- Added Codacy corrections (24/03/2025)
- Added /shop to Basket Routes (24/03/2025)
- Added componenets to be overrided to allow perosnalisation (24/03/2025)

## v0.10

- Renamed table shop_media to shop_product_media (23/03/2025)
- Added ProductItem to manage the different versions of a product (23/03/2025)
- Renamed basket->products to productItems (23/03/2025)
- Added search bar component (23/03/2025)

## v0.9.1

- Corrections due to Codacy analysis (22/03/2025)

## v0.9

- Added relation to user in entities (22/03/2025)
- Suppressed payment->number as redundant (22/03/2025)
- Suppressed basket->identifier as not used because of number (22/03/2025)
- Changed format of basket number to be abale to have it in url but not predictable (22/03/2025)
- Move product added message below Basket (22/03/2025)
- Added +/- buttons (22/03/2025)

## v0.8.3

- Added a check to see if entity has already been processed for resizeImage() (09/03/2025)

## v0.8.2

- Added raw for product description (09/03/2025)

## v0.8.1

- Corrected call of getProductMediasNames() (09/03/2025)

## v0.8

- Added require of vich uploader to composer.json (03/03/2025)
- Renamed Media to PrductMedia (03/03/2025)
- Added ROLE_ADMIN requirement for shop management (03/03/2025)
- Added link to shop from dashboard (09/03/2025)
- Corrected component to display no product image in case of no image (09/03/2025)
- Added resize of photo for ProductMedia (09/03/2025)
- Added default image for ProductMedia (09/03/2025)

## v0.7

- Added "shop/" to product url  (01/03/2025)
- Corrected translation for country (01/03/2025)
- Changed Product field isNumeric to file (01/03/2025)
- Renamed table stripe_payment to shop_stripe_payment (01/03/2025)
- Suppressed description from Payment as not useful (01/03/2025)
- Renamed Payment->orderId to number as in basket (01/03/2025)
- Added management of shop via EasyAdmin (made use of word management instaed of admin as less used) (01/03/2025)

## v0.6.2

- Added link to product from its title (22/02/2025)

## v0.6.1

- Added shipping by default for basket creation (22/02/2025)
- Added currency in config (22/02/2025)

## v0.6

- Added basket number (13/12/2024)
- Added email sent to customer (13/12/2024)
- Added shipping (22/02/2025)
- Modified styles for products and basket (22/02/2025)

## v0.5.1

- Added translation domain by default (07/11/2024)
- Change "readonly" for product and based on basket.status, more accurate (07/11/2024)

## v0.5

- Finalized payment process (07/11/2024)
- Added empty and validated baskets (07/11/2024)

## v0.4

- Added FormType (06/11/2024)
- Added address fields as independant fields (06/11/2024)
- Added removal of a product (06/11/2024)
- Added translations (06/11/2024)
- Renamed Cart to Basket (06/11/2024)

## v0.3.1

- Corrected Cart entity (05/11/2024)

## v0.3

- Added Cart actions (05/11/2024)

## v0.2

- Revival of Bundle (26/09/2024)
- Added main Product (26/09/2024)
- Added Cart (26/09/2024)
- Added Media (26/09/2024)

## v0.1.2

- Corrected `composer.json` (05/12/2018)

## v0.1.1

- Removed required in composer.json (22/05/2018)
- Changed required versions in composer.json (04/12/2018)

## v0.1

- Creation of bundle (14/09/2017)
