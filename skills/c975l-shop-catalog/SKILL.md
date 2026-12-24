---
name: c975l-shop-catalog
description: "Use this skill when working with the shop's catalog in a Symfony application built on the c975L ecosystem — products, categories, purchasable items, their pictures and downloadable files, the public listing and product sheet, ordering and searching, and what a card says of itself. Covers where the money settings actually live and how the shop is composed in the back-office rather than overridden. Triggers on: ui_report, ReportTargetProviderInterface, ProductReportTargetProvider, ReportStateField, report a problem, ui_page_sections, PageSectionProviderInterface, shop_product page sections, age, AgeWarning, AgeGate, AgeVerifier, age verification, label.age_verification_required, item_age_gate, site-age-warning, label.age_invalid, label.age_range_reversed, validateAgeRange, section-wrap, Product entity, ProductCategory, ProductItem, ProductMedia, ProductItemMedia, ProductItemFile, ProductStateService, shop_product_state, shop_item_format, ShopService, ProductService, ProductCategoryService, findAllListed, findListedCategories, ProductRepository, findAllSorted, shop_index, product_display, category_display, limitedQuantity, orderedQuantity, itemCondition, weight, availableAt, giftCardValue, giftCardText, giftCardScratch, isGiftCard, ProductDuplicator, template, isTemplate, setTemplate, createTemplate, createProduct, product template, ProductExportProvider, ProductImportProvider, ProductCategoryExportProvider, ProductCategoryImportProvider, export selection, import content, hidden, isHidden, setHidden, isDeleted, getVisibleItems, product_preview, upcoming.html.twig, isReleased, recycle bin, TrashBatchDeleteTrait, ProductSearchComponent, CategorySelectorComponent, ShopSettings, shop_settings, category blocks, shop-currency, shop-shipping, shop-shipping-country, shop-shipping-free, shop-return-days, shop-handling-days, shop-transit-days, ShopSampleCatalog, ShopDemoFixtureProvider, DemoFixtureProviderInterface, ShopDemoOrderLinker, DemoFixtureLinkerInterface, demo catalogue, DemoFixtureMediaCopier, ReplacingFile, ProductCatalogWriter, ProductCatalogWriterInterface, catalogKey, itemsWithFile, setKeys, findWithFile, PlaceholderMediaProviderInterface, ShopTranslator, ShopTranslatedLocales, ShopLinkLocalizer, ShopPublicUrlResolver, ShopTranslationPurgeListener, ContentLocaleScreen, contenu, data-content-locales, action-translate, shop_index_localized, product_display_localized, category_display_localized, PRODUCT_FIELDS, CATEGORY_FIELDS, ITEM_FIELDS, SETTINGS_FIELDS, promptValues, translatedLocales, forShop, forProduct, forCategory, LocalizedUrlGenerator, hreflang, alternates, price-label, --price-size, IMAGE_TYPES, sanitize_html, c975l.rich, ShopMcpProvider, ShopCategoryTools, ShopMcpAccess, McpToolProviderInterface, shop_list, shop_get, shop_create, shop_edit, shop_category_list, shop_category_get, shop_category_create, shop_category_edit, findWithProductCount, /api/mcp, ProductUpdater, updateCategory, redirectSlugChange."
---

# c975L ShopBundle — catalog

> A product is a sheet; what is actually bought are its items. Everything a listing shows about a product — its price, its formats, whether it can be bought at all — is read from those items, never stored on the product.

**Package:** `c975l/shop-bundle` · **Bundle:** `c975L\ShopBundle\` · **Twig namespace:** `@c975LShop` · **Translation domain:** `shop`

**Key source paths:**
`src/Entity/Product.php`, `src/Entity/ProductCategory.php`, `src/Entity/ProductItem.php`, `src/Entity/Media.php`, `src/Repository/ProductRepository.php`, `src/Service/ProductStateService.php`, `src/Service/ShopService.php`, `src/Management/ProductDuplicator.php`, `src/Management/ProductExportProvider.php`, `src/Management/ProductImportProvider.php`, `src/Service/ProductCatalogWriter.php`, `src/Twig/ProductStateExtension.php`, `src/Twig/Components/`, `src/Service/ShopTranslator.php`, `src/Service/ShopTranslatedLocales.php`, `src/Service/ShopLinkLocalizer.php`, `src/Service/ShopPublicUrlResolver.php`, `src/Listener/ShopTranslationPurgeListener.php`, `templates/shop/`, `templates/product/`, `templates/category/`, `templates/components/`, `sass/`

**Related skills:** `c975l-shop-blocks`, `c975l-shop-checkout`, `c975l-shop-seo` in this same bundle, and `c975l-blocks`, `c975l-media` in UiBundle beside it.

## The three entities

| Entity | Holds | Never holds |
| --- | --- | --- |
| `Product` | title, slug, description, `brand`, `language`, `age`, `availableAt`, position, `hidden`, `isDeleted`, medias, categories, blocks, `relatedProducts`, `giftCardText`, `giftCardScratch`, `catalogKey` | a price |
| `ProductItem` | price and `priceBefore` (**cents**), vat (0 to 100), `sku`, `gtin`, `limitedQuantity`, `orderedQuantity`, `service`, `itemCondition`, `weight` (**grams**), `hidden`, `withdrawn`, `giftCardValue`, `catalogKey`, one media, one file | its own page, a recycle bin |
| `ProductCategory` | name, slug, description, products (`ManyToMany`) | a price |

`Product` implements `HasBlocksInterface` — its sheet is composed in the back office, see
`c975l-shop-blocks`. Prices are integers in cents throughout; divide by 100 at display and never store
a float.

A product's and an item's pictures are JPEG, PNG, WebP or GIF (`ProductItemMediaType::IMAGE_TYPES`), and what an
editor writes in a description prints through `|sanitize_html('c975l.rich')`, CoreBundle's sanitizer. Only the
JSON-LD stays `|raw`, `RichTextEscapingTest` holding the list.

## Hidden, recycle bin, and what the public may read

`Product` carries two flags, and **every public read honours both**: `hidden` (a product is set aside - a new one
starts that way, so nothing goes on sale by being saved) and `isDeleted` (the recycle bin — `ProductCrudController`'s
delete action only sets this from the catalogue, and removes for good from the bin, row or batch, at `site-role-admin` only; the bin's batch is ConfigBundle's `TrashBatchDeleteTrait`, the role checked before the first row and one message for the whole selection). The two are not the same thing: hidden means "not shown, nothing lost" and answers
404, trashed means "on its way out" and answers 410.

| Read through | Answers |
| --- | --- |
| `ProductRepository::findAllSorted()`, `search()`, `findByCategorySlug()`, `findRandomProducts()`, `findAvailableProductsExcluding()`, `findByCategoriesExcluding()` | not hidden, not trashed, past `availableAt` |
| `ProductRepository::findOneVisibleBySlug()` | not hidden, not trashed — what blocks and components naming a product read |
| `ProductRepository::findOneBySlug()` | any state — the sheet itself, which then answers 410/404, or its short page while dated ahead |
| `ProductRepository::hasScheduled()` | whether the catalog holds a product whose `availableAt` is still ahead — what the block cache reads (see `c975l-shop-blocks`) |
| `ProductRepository::findNotDeleted()` | hidden ones included, trash excluded — the back-office pickers (`ShopBlockChoices`) |

`ProductController::display()` throws `GoneHttpException` for a trashed product and a 404 for a hidden one, and
renders `product/upcoming.html.twig` for one not released yet (its title and its day, `noindex`);
`product_preview` (`/shop/products/{slug}/preview`, admin only) renders the whole sheet with the block cache disabled
and a banner. **A new lookup added anywhere must pick from that table rather than write its own `where`** — a hidden
product leaking into a listing, a block, a basket (`ProductBasketItemProvider::validateAddition()` refuses one) or the
sitemap is the failure mode this split exists to prevent.

Urls are kept in order through ConfigBundle's `Redirect`: renaming a product writes a 301 from `/shop/products/<old>`,
deleting it for good writes a `gone` row answering 410 there permanently.

`ProductItem` carries **one** flag of its own, `hidden` (with `withdrawn` beside it, telling the catalog's setting aside from the editor's): an item set aside keeps its file, its picture and
its stock but leaves everything the public reads. Read it through **`Product::getVisibleItems()`** — the sheet, the
`shop_product_items` block, `ProductStateService`, `ProductSnippetBuilder`, `ProductJsonLdExtension` and
`ProductRecommendationService` all do, and `ProductBasketItemProvider::validateAddition()` refuses one. `getItems()`
still holds them all, and is what the back-office form, `ProductExportProvider` and `ProductDuplicator` read.
There is deliberately **no `isDeleted` on an item**: the recycle bin exists to keep a url answering 410 while it can
still be restored, and an item has no url — so an item nobody wants back is deleted outright.

## Duplicating a product

`ProductDuplicator` (`src/Management/`) copies a whole product — its pictures, its items with their own
picture and downloadable file, its categories and the blocks of its sheet — behind the `duplicate` action
of `ProductCrudController`, available from the products index and from a product's own edit screen.

Two rules it exists to enforce, to be honoured by anything else copying a media: **the file is copied on
the disk under a name of its own**, never shared with the original, which deleting either product would
otherwise take from the other; and the copy is never handed back to Vich, whose storage *moves* the file
it is given and would re-run the resizing and the thumbnail generation. A block naming the product it
sits on (`productSlug`) is repointed at the copy, one naming another product is left alone, the
items' `orderedQuantity` is reset — nothing has been sold of a copy — and **the copy is hidden**, whatever the
original was.

The same copy makes a **template** (`Product::$template`): `createTemplate` copies a product into one, the
product itself left untouched, and `createProduct` draws a new product from a template (`?template=` on the
`duplicate` url). A template is **hidden for good** — `setHidden(false)` cannot reveal it — so every public read
already skips it; the back-office lists templates apart, behind the `templates` global action, and offers no
*New* there, a template never being made from an empty form.

**`limitedQuantity` has three meanings, and every read must honour all three:** `null` is an unlimited
stock, `0` an item withdrawn from sale, anything above `orderedQuantity` still buyable. Treating `0` as
"unlimited" puts a withdrawn item back on sale.

## What a card says of itself

`ProductStateService` resolves it once, from the **published** items, and the listing, the sheet, the
recommendations and the `shop_product` block all read the same answer:

```twig
{% set state = shop_product_state(product) %}
{{ state.badge|trans({'%discount%': state.discount}, 'shop') }}   {# label.coming_soon | label.sold_out | label.discount | label.limited_quantity | label.free | label.new | null #}
{{ state.price|payment_short_price(state.currency) }}   {# "12 €", yet "12,50 €": zeros left out, as on every shop price #}
{{ shop_item_format(productItem)|trans({}, 'shop') }}   {# label.physical | label.digital | label.service #}
```

`state` carries `badge`, `soldOut`, `availableAt`, `price` (the lowest of the items), `priceBefore`,
`discount`, `currency`, `singlePrice` and `formats`. The badge is the single most useful thing to say,
in that order of precedence: coming soon, sold out, discount, limited quantity, free, new (created
within 30 days). `label.discount` is the one badge carrying a figure, hence the `%discount%` parameter
passed to every key.

`priceBefore` is the struck-through price, and it is read from **the very item the card prices itself
on** — the cheapest one — so the two figures always name the same offer. `getItemPriceBefore()` and
`getItemDiscount()` (`shop_item_price_before()` / `shop_item_discount()` in Twig) do the same for a
single item on the sheet. Both **ignore a `priceBefore` that is not above the price**, and a cut
rounding down below 1 % publishes no discount at all: that guard is what keeps a stale value out of
the cards and out of the `ListPrice` the graph publishes. In the EU the figure must be the lowest
price charged over the last 30 days (Omnibus), which the form's help text says and no column
enforces.

**Compute none of this in a template.** A card recomputing "is it sold out" inline drifts from the
button that is or is not disabled, and from the `availability` the structured data publishes.

## The public pages

| Route | URL |
| --- | --- |
| `shop_index` | `/shop` — `?order=newest\|price_asc\|price_desc`, `?price=`, `?format=`, `?stock=`, `?p=` for the page |
| `shop_index_localized` | `/{_locale}/shop` — same screen, another language (see **Languages** below) |
| `product_display` | `/shop/products/{slug}` |
| `product_display_localized` | `/{_locale}/shop/products/{slug}` |
| `category_display` | `/shop/category/{slug}` |
| `category_display_localized` | `/{_locale}/shop/category/{slug}` |
| `shop_download` | `/shop/download/{token}` — see `c975l-shop-checkout` |
| `shop_merchant_feed` | `/shop/merchant-feed.xml` — `?language=`, see `c975l-shop-seo` |
| `shop_terms_of_sales` | `/shop/terms-of-sales`, unless SiteBundle serves it |

Every one of those templates extends `@c975LShop/layout.html.twig`, which overrides UiBundle's
`container` block to drop the wrapper an app's layout puts around a page's content — SiteBundle's
`.container` among them. The page measure is then each template's own: it wraps what it writes itself in
a `.section-wrap` and leaves `<twig:c975LUi:Blocks:Blocks/>` bare, every block carrying one already. The
product sheet is the exception, its blocks sitting inside the grid column beside the gallery, so the
wrapper goes around the whole sheet.

The sheet prints `<twig:c975LUi:Alert:AgeWarning age="{{ product.age }}"/>` above what the visitor
decides on, and the fragment carries the guards: a product declaring no `age`, and a site leaving the
setting empty, render nothing. The sentence itself is the site's, written once in CoreBundle's
`site-age-warning`, which a multilingual site translates in the back office. The field is also the
graph's `audience` (see `c975l-shop-seo`).

A section another bundle adds to some products only comes through UiBundle's
`PageSectionProviderInterface`, page `shop_product`: the sheet draws it with
`ui_page_sections('shop_product', product, after)` after the description, after the reviews, and
in a closing call after the recommendations for any other `after`.

Visitors report a problem on a sheet through UiBundle's `ui_report('shop_product', product.id)`,
drawn after the reviews and outside every cache. `ProductReportTargetProvider` offers the
`shop_product` kind closed by default (`isReportedByDefault()` false) and resolves only what
`findAvailableByIds()` returns; the product form carries `ReportStateField::new('shop_product')`.

A product of 18 or more (`18-`) is paid for and downloaded once CoreBundle's age verification
found the visitor of age, on a site that filled its three `age-verification-*` keys. The basket fills
freely: `toBasketData()` writes the product's `age` on the line, and PaymentBundle's checkout draws the
gate in place of its form and turns back a form posted around it (`Basket::getMinimumAge()`). The sheet
only says so, as `label.age_verification_required`, outside every cached fragment and to a visitor not
verified yet, and `ProductItemDownloadController` draws `product/item_age_gate.html.twig` in place of the
file, leaving the link unspent.

`age` is a free text field validated to the very format the graph reads: one to three figures, and a
second group only with its dash (`3-8`, `15-`, `3`), refused as `label.age_invalid` otherwise, plus
`Product::validateAgeRange()`, an `#[Assert\Callback]` refusing a range written backwards as
`label.age_range_reversed` — both messages live in `translations/validators.*.xlf`. It travels with the
product: `ProductExportProvider` writes it, `ProductImportProvider::fillProduct()` reads it back, and
`ProductDuplicator` carries it onto the copy.

**The order parameter is `order`, not `sort`** — that is the name the listing has been shared and
indexed under since it had page links. An order the listing does not offer falls back on the shop's
positions rather than erroring.

The listing grows on scroll rather than turning pages: UiBundle's `infiniteScroll` controller fetches
the `?p=` page the "Voir plus de produits" link points to and appends its cards. That link and the three
`data-infiniteScroll-target` attributes (`list` on the cards, `next` on the link, `count` in the footer)
are one contract with the controller, read in the fetched page as well as in the current one - renaming
either end leaves the listing stopped at twelve products. `?p=` stays a real page all the same: it is
what a crawler follows and what a visitor without javascript gets.

Price ordering happens in `ShopService`, not in DQL: a product's price is the lowest of its items,
which no `ORDER BY` can read without collapsing the rows the joined medias and items spread it over.
Products carrying no item close the list whichever way it is ordered.

`ProductRepository::findAllSorted()` reads medias, categories and items, one query per collection
(`withCollections()`) — the cards read all three, and dropping one puts an N+1 back on the listing.

The three filters read from the items are applied the same way, in `ShopService::filter()`:
`?price=min-max` in **cents** (upper bound exclusive, left empty on the open-ended last band),
`?format=physical|digital|service`, `?stock=available`. The price bands are cut from the catalogue's
own highest starting price (`ProductRepository::findMaxLowestItemPrice()`) — the very figure
`matchesPrice()` compares them against — never written out, so they suit the shop they are offered on. A `price` range is parsed rather than checked against the bands currently
offered, so a shared url survives the catalogue's prices moving. **They are on `/shop` only** — a
category page lists what its category holds, with no pagination of its own to filter.

## Languages

A shop declaring a single language never reads any of this: `ContentTranslator` short-circuits on `isActive()`, and the urls, the sitemap and the back-office are exactly what they have always been.

**Which url answers** is `ShopTranslatedLocales` — `forShop()`, `forProduct()`, `forCategory()`, each returning every language the site declares. The three screens answer in all of them, translated or not: `/en` is the language the shop is being read in, not a claim about the row. Do not gate a localised url on whether the row was translated — a sheet is mostly this bundle's own interface, and sending a visitor reading `/en/shop` back to `/shop` at the first click on a card is the fault this replaced.

**What a row really says** is `ShopTranslator::translatedLocales()` — a different question, and what an `hreflang` group will name the day the shop declares one. Nothing calls it yet.

**Translating** goes through ConfigBundle's `ContentLocaleScreen`: the **Translate** action of the Products and Categories indexes (`.action-translate`) reopens the very same edit screen in the chosen language, url parameter `contenu`, with the tab strip `[data-content-locales]` above it. `ShopTranslator::promptValues()` fills each field with what that language already says or the source between brackets; `stage()` stores it on the flush that saves the row, a field left holding the bracketed source counting as nothing written. Declare a field on the language screen with **the very type the writing screen uses** — a rich text translated through a plain textarea shows the markup as source and stores the answer stripped of it. A variant has no screen of its own: the product's language screen carries each saved variant's `ITEM_FIELDS` as unmapped `item_<id>_<field>` fields, staged under the variant.

Translatable: `PRODUCT_FIELDS` (`title`, `description`, `giftCardText`), `CATEGORY_FIELDS` (`name`, `description`), `ITEM_FIELDS` (`title`, `description`), `SETTINGS_FIELDS` (`intro`). A slug, an SKU, a GTIN, a brand and the invoice are not words a translator writes.

**Links.** `ShopLinkLocalizer` (UiBundle's `InternalLinkLocalizerInterface`) rewrites this bundle's own stored links into the language being read, carrying the anchor and the query over. What a template generates goes through ConfigBundle's `LocalizedUrlGenerator::path()`; what needs an absolute url goes through `ShopPublicUrlResolver`.

**Purge.** `ShopTranslationPurgeListener` takes a row's translations away with the row — translations name their owner rather than pointing at it, so no foreign key does it. The id is recorded on `preRemove` and the delete runs on `postRemove`, Doctrine having set the id back to null by then.

## Composing the chrome

Nothing around the listing is written in a template any more: what the shop says of itself — delivery
terms, a welcome message, arguments, a footer band — is composed in the back-office with UiBundle's
kinds, in the three places this bundle owns blocks:

- **the shop's index** — the single `ShopSettings` row, edited on the dashboard's *Shop page* screen,
  rendered above the listing by `shop/index.html.twig`. That row also holds `intro`, the one plain-text
  line the index prints above its blocks; left empty, the page falls back to `label.info_shop_link`, the
  sentence the back-office menu describes the shop link with.
- **a category page** — `ProductCategory` blocks, edited in the category's own CRUD, rendered under its
  description.
- **a product sheet** — `Product` blocks, edited in the product's CRUD (see *Composing a product sheet*
  in the README).

`ShopBlockOwnerResolver` names the three owner types (`product`, `product_category`, `shop`), so a block
can be dragged from one to another, and `ShopBlockEditUrlProvider` points the front-end hover button at
whichever screen composes it.

Everything else is styled through CSS variables. `sass/_variables.scss` mixes its tokens out of
`--primary`, `--secondary`, `--text` and `--background` so a site retuning its theme moves the shop with
it; the two stock colours are the deliberate exception, a stock level being a status and not a brand.
Tokens are declared on `:root, [data-theme]`, per UiBundle's own contract.
Prices wear PaymentBundle's `price` and `price-label` classes, so they read like every other price on
the site; the product card only narrows its own through `--price-size`.

The public templates are mobile first: a single column is the default and the grids widen through
`auto-fill` / `minmax()`. The items of a sheet are an **exclusive accordion built on
`<details name="product-items">`** — HTML's own, so this bundle ships no JavaScript of its own.

## Moving a catalogue between environments

`ProductExportProvider` / `ProductImportProvider` (and the `ProductCategory` pair beside them) carry a
product whole — pictures, items with the file they are bought for, sheet blocks, categories, related
products, published and trashed flags — as a zip, through ConfigBundle's **Export sync (everything)**
shortcut, the product index's **Export selection** batch action, and the **Import content** screen.
Everything is matched by slug, never by id: a product by its own, an item by its slug within its product.

Files are laid back under the names they were served under, so a synced catalogue keeps its image urls.
An import **never deletes what it cannot put back**: a product or an item the archive does not name is
left where it is, its file being what a customer has paid for. Affinities are recomputed rather than
carried, and the baskets' download links belong to the payments.

## Written by another bundle's catalog

`ProductCatalogWriter` implements UiBundle's `ProductCatalogWriterInterface`: a catalog (BookBundle) writes
its products here under a `catalogKey`, unique over each table. The product is created once, hidden
unless it comes out today or later (`availableAt` then brings it into the listings by itself), and is the
shop's from then on; its `language` and `availableAt` follow the catalog's when given, its items follow the catalog's title, price, `gtin` (when given) and file (the slug kept), and its description in each language it gives one, the editor's kept for the others, the file copied in through a
`ReplacingFile` only when its size or date changed. An item is looked up by its key over the whole table and
moved to the product written, so a product key that changed does not write it twice. A dropped item is
hidden and marked `withdrawn`, never deleted, and shown again once the catalog sells it again; one the editor hid is never shown again by the writer. The catalog's other languages
are stored through `ShopTranslator`, one it leaves out keeping the editor's translation. `itemsWithFile()`
(reading each item's text back in every language) and `setKeys()` serve a one-shot import, `setKeys()` leaving a key another row already carries where it is.

## Seeding a demo catalogue

`ShopSampleCatalog` holds a made-up catalogue once as plain data — six products over three categories,
one on sale, one running out of stock, one downloaded, one service. Two consumers read it:
`ShopShowcaseProvider` builds never-persisted entities for the block showcase, `ShopDemoFixtureProvider`
(UiBundle's `DemoFixtureProviderInterface`) hands the lot over to whichever demo site loads it - this
bundle ships no command that writes to a database.
Enriching the catalogue therefore shows up in both. Everything a visitor reads is a key of the `shop`
domain, so a demo site seeded in Spanish reads as a Spanish shop.

Pictures and the downloadable file come from what the site declares through
`PlaceholderMediaProviderInterface`, **as a temporary copy** made by UiBundle's `DemoFixtureMediaCopier`: an
upload moves the file it is handed. A
product takes the images keyed **`shop/<slug>`**, all of them, each carrying its `position` - that order
is the one its slider leafs through. Failing those, one of the generic pool, rotated over the catalogue.
A site declaring neither still gets its catalogue, cards falling back on the bundle's own "no picture" image.

`ShopDemoOrderLinker` (CoreBundle's `DemoFixtureLinkerInterface`) writes the orders that catalogue has
already taken, once it has been flushed - a linker and not a provider, an order copying its lines off the
catalogue the way a checkout copies them rather than pointing at it. Two of them, one posted and left
unshipped for the guided project to mark as sent, one for a service, and a third charged below its total -
dated relative to the load so the basket integrity check still reports it. **The total holds the lines alone**,
`Basket::getPayable()` adding the shipping on top of it: a total already carrying it is what the basket
integrity check reads as a mismatch.

Only the categories and the products are yielded, their items, pictures and files riding the ORM cascade.
An item given no slug is named off its title by
`ProductItemListener` on persist, exactly as one typed in the back office is, and keeps it on a rename — the
catalogue's own item slug is what the showcase carries, nothing more.

## Search and category selector

`ProductSearchComponent` and `CategorySelectorComponent` are Live Components. A Live Component needs a
**single root element carrying `{{ attributes }}`**, written whatever the shop holds — a selector
rendering nothing when there is no category yet breaks the component, so the root stays and its
contents are what disappears.

The search answers at most `ProductRepository::SEARCH_LIMIT` products in the shop's own order (position), cut on their ids before the cards are
fetch-joined, translated by `ShopTranslator::apply()` like every listing. The selector carries the page's
locale as a `LiveProp` and redirects through `LocalizedUrlGenerator::path()`, so a category picked on
`/en/shop` leads to `/en/shop/category/x`.

The selector, the `shop_categories` block, the sitemap and `shop_categories_count()` all offer the **listed** categories only
— `ProductCategoryService::findAllListed()`, read by `ProductRepository::findListedCategories()` through the
same `available()` rule as the listing — so an empty category is never linked to. `findAll()` stays the back office's.

## Money settings are PaymentBundle's

`shop-currency`, `shop-shipping-country`, `shop-shipping-free`, `shop-return-days`, `shop-handling-days`, `shop-transit-days`, `shop-name` and `url-terms-of-sales`
are declared and owned by **PaymentBundle**, read here through ConfigBundle's `config()`. This bundle
declares exactly one key of its own, `shop-test-mode`.

`shop-shipping`, the single flat rate, is gone since Payment 6.5 — a parcel is priced by
`ShippingRateResolverInterface` on its weight and its zone. The weight is the shop's own:
`ProductItem::$weight`, **whole grams**, `null` on anything it does not weigh — carried by the export
archives, by `ProductDuplicator`, and read by the checkout through `c975l-shop-checkout`.

**Do not redeclare a `shop-*` money key in this bundle** — two declarations of one slug is a shop
charging one price and displaying another.

## Do not

- **Do not hand VichUploader a plain `File`** when seeding a media — `UploadHandler::hasUploadedFile()`
  ignores it in silence, writing the row with no file name and nothing on the disk. Hand it a
  `ReplacingFile`, the way `ProductImportProvider` does.
- **Do not have a fixture provider empty a table** — a demo site keeps its own content in those very tables.
- **Do not write a demo order's shipping into its total** — `getPayable()` adds it, and a doubled total lights up the integrity check.
- **Do not move an item with `removeItem()`** — `items` is `orphanRemoval`, so the row is deleted; `addItem()` on the new product is the whole move.
- **Do not persist a new `ProductItem` before its file and slug are set** — Vich uploads in `prePersist`, and builds the path from both slugs.
- **Do not store a price on `Product`** — it is the lowest of its items, resolved at read time.
- **Do not print an editor's text with `|raw`** — `|sanitize_html('c975l.rich')`.
- **Do not add `image/svg+xml` to `IMAGE_TYPES`** — an svg opened directly runs its scripts on the site's origin.
- **Do not store prices as floats**, and do not show a currency per item — `shop_currency()` (`shop-currency`) is the one the basket charges; `ProductItem.currency` is history.
- **Do not write a `preFlush` listener** — the catalog's listeners run on `prePersist` and on a real `preUpdate` change set, so a visitor's flush never re-signs a product.
- **Do not give two items of a product the same title** — `Product::validateItemSlugs()` refuses the second, the slug being the anchor, the sku and the archive key.
- **Do not treat `limitedQuantity: 0` as unlimited.**
- **Do not loosen the `age` pattern** — anything the entity accepts and `audience()` cannot read is a warning dropped in silence.
- **Do not compute a badge, a price or a format in a template** — call `shop_product_state()`.
- **Do not read `product.items` in anything the public sees** — `getVisibleItems()` is the public read.
- **Do not add an `isDeleted` to `ProductItem`** — it has no url to protect; hide it or delete it.
- **Do not rename `?order=`** to `?sort=`; shared and indexed urls carry the name it has.
- **Do not drop a collection from `ProductRepository::withCollections()`**, nor join two of them in one query:
  their rows multiply one another.
- **Do not wrap `<twig:c975LUi:Blocks:Blocks/>` in a `.section-wrap`** — each block carries one, and a
  second one applies the gutter twice. The shop's layout deliberately poses none.
- **Do not declare a `shop-*` money key here** — they are PaymentBundle's.
- **Do not add JavaScript for the items accordion** — `<details name>` already does it.
- **Do not hardcode a colour in `sass/`** — every one goes through a token.
- **Do not remove the root element of a Live Component** when its collection is empty.
- **Do not leave `exportSelection` out of a `reorder()` call** — `reorder()` turns EasyAdmin's priority
  ordering off for the whole page, and the batch bar then falls back to the declaration order, which puts
  delete first. Name the export, never `batchDelete`, which throws where it is disabled.
- **Do not decide `ProductCrudController::deleteEntity()` on `isDeleted()` alone** — it reads the screen (`trash=1`, kept on the bin's batch by `EasyAdminActionHelper::trashBatchDelete()` given the url generator): a replayed trash on a row already in the bin must not remove it for good.
- **Do not gate a localised url on whether the row is translated** — `ShopTranslatedLocales` answers every declared language on purpose; what a row says is `ShopTranslator::translatedLocales()`, a separate question.
- **Do not declare a language-screen field with a different type from the writing screen** — a rich text under a plain textarea loses its markup on save.
- **Do not generate a shop url with the plain router** in anything a visitor clicks — `LocalizedUrlGenerator::path()` for a relative one, `ShopPublicUrlResolver` for an absolute one.
- **Do not read a row's id in a `postRemove` listener** — Doctrine has already nulled it; record it on `preRemove`, as `ShopTranslationPurgeListener` does.
- **Do not add `[/?#]` to `ShopLinkLocalizer`'s patterns** — a sub-path would let PaymentBundle's `/shop/basket/...` match, and no route of this shop has one.
- **Do not move a catalogue with the SQL/CSV/JSON dumps** — they carry one table at a time; the zip export carries a product whole.

## An agent adding a hidden product

`Mcp\ShopMcpProvider` (key `shop`, `McpToolProviderInterface` of c975l/core-bundle) gives the site's `/api/mcp` its tools behind `site-role-admin`, the four of the categories yielded from `Mcp\ShopCategoryTools`, and from `Mcp\ShopAdminTools` the items with their prices and stock, the sheet beyond the texts, showing a product (refused without an item on sale), the recycle bin (the purge through `Service\ProductTrash`, which `ProductCrudController` calls too) and the shop page's intro, the role check, the validation and the slug making shared in `Mcp\ShopMcpAccess`. `shop_list` and `shop_get` read the catalog, hidden products included, trash and templates left aside, the items' prices and stock as read only figures; `shop_create` adds a hidden product without any item, its slug from `UniqueSlug`; `shop_edit` writes only the title, description, slug or categories given, the category ids replacing the product's own as the back office's field does — `shop_list`, `shop_get` and `shop_edit` give each category as `{id, name}`, so the set can be read before it is replaced. `shop_category_list` (with `ProductCategoryRepository::findWithProductCount()` and a `listed` flag read off `findListedCategories()`) and `shop_category_get` read the categories; `shop_category_create` adds one holding no product, so listed nowhere until a product on sale is filed under it — a category has no hidden state of its own; `shop_category_edit` writes only its name, description or slug. Every write runs the entity's constraints through the validator as the back office's form does, and saves through `Service\ProductUpdater` — `update()` for a product, the same call as `ProductCrudController::updateEntity()`, `updateCategory()` for a category, the same call as `ProductCategoryCrudController::updateEntity()`: a changed slug redirected (301) from the old url. A title or name renamed keeps its slug, as the locked slug field does on the back office. An edit of a product or category already visible shows on the site at once, the instructions and both edit tools saying so: `ShopCacheInvalidationListener` drops the categories tag on a product saved too, the categories listed depending on the products they hold. A product shown by an agent needs an item on sale, a template answers as unknown to every tool, and nothing an agent does discounts, uploads a picture or orders the categories.
