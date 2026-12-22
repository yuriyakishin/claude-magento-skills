# Code rules

Contents: PHP · Magento architecture · Config and secrets · External APIs · Database · Admin ·
Storefront (blocks/ViewModels, Luma, GraphQL, Hyvä) · Strings and translations · Comments · composer.json

## PHP

- PHP 8.1+ (unless the module needs more). Every PHP file starts with
  `<?php` + `declare(strict_types=1);` — except `registration.php`, which follows the core
  (no `declare`).
- Dependencies — promoted constructor properties `private readonly`. Optional arrays
  from di.xml (`array $data = []`) go last.
- Types on all arguments, return values and properties. `mixed` — only if it really is anything.
- `enum` for fixed sets of values (method codes, point types), but `system.xml`
  source models still return strings.
- Casts without a space: `(int)$x`, `(string)$value` — as in Magento core.
- No `print_r/var_dump/die`, commented-out code, unused methods.
- The `empty()` trap: `empty("0")` is true. For settings where 0 is a valid value
  (price, limit), check `$value === null || $value === ''`.

## Magento architecture

- **Service contracts** — in `Api/` (`*RepositoryInterface`, `*ManagementInterface`),
  data — `Api/Data/*Interface`. Concrete classes — `Model/`. Wiring — `<preference>` in `etc/di.xml`.
- **DTOs and models** are created only through the generated factory
  (`XxxInterfaceFactory->create(['param' => $value])`), never `new` in production code.
  `new` is fine in tests.
- The class named in `<preference for="XInterface" type="X">` must implement `XInterface`.
- Persistence — through a repository and a ResourceModel, not `$model->load()/save()`.
- **No ObjectManager** in business code. Heavy dependencies that are not always needed — `Proxy` in di.xml.
- **No sessions** (`Checkout\Model\Session`, `Customer\Model\Session`) in services, carriers,
  repositories. Sessions only in controllers/blocks/ViewModels/LayoutProcessors.
  Everything a service needs is passed as arguments. Otherwise admin orders, REST, GraphQL and cron break.
- Plugins: prefer `before`/`after`; `around` only when there is no other way.
  Do not plug into a method the class calls on itself via `$this->` (see gotchas.md).
- Plugins and `di.xml` in the right area: global `etc/di.xml` only for what is needed
  everywhere; storefront — `etc/frontend/di.xml`, admin — `etc/adminhtml/di.xml`,
  `etc/webapi_rest/di.xml`, `etc/graphql/di.xml`.
- Names in di.xml (`<item name>`, `<plugin name>`) are meaningful and prefixed with the module
  (`acme_novaposhta_import_command`), not copied from examples.
- Own exceptions — in `Exception/`, extending `LocalizedException` (if the message is
  for the user) or `\RuntimeException` (internal).

## Config and secrets

- One `Model/Config` class per module: methods `isEnabled(?int $storeId = null)`,
  `getApiKey(?int $storeId = null)` etc. Paths are constants of that class.
- Config is read **at call time** with store scope. Do not cache values in the constructor:
  singleton objects live for the whole request, and in a multi-store setup that yields the wrong store's values.
- Keys/tokens: field `type="obscure"` + `backend_model` `Magento\Config\Model\Config\Backend\Encrypted`,
  read via `EncryptorInterface::decrypt()`. Default in `config.xml` is empty.
- Config paths already published in old versions are not renamed without a migration.

## External APIs

- One client per external service (`Model/Api/Client` or `Service/...`): the only place
  with the URL, key and headers.
- A timeout is mandatory (connect and response); sensible retries only for idempotent requests.
- The response is checked: HTTP code, valid JSON, success flag in the body (`success`, `errors`).
  On error — the module's own exception with a clear message, not blind access to `['data']`.
- Logging — to the module's own file (`var/log/<vendor>_<slug>.log`, a logger virtualType in di.xml):
  method, duration, error code. Never log keys or customer personal data.
- Whatever is called on the storefront on every recalculation (rates, availability) is cached
  (own cache type or `CacheInterface` with a module tag) and has a fallback
  if the service is down: the storefront must not crash or show an empty price.

## Database

- Schema — `etc/db_schema.xml`; next to it **always** `etc/db_schema_whitelist.json`
  (`bin/magento setup:db-declaration:generate-whitelist --module-name=<Vendor>_<Module>`).
- Initial/reference data — `Setup/Patch/Data/*`; schema changes — declarative only.
- Tables prefixed with the module: `<vendor>_<slug>_*` for new modules (old modules keep their names).
- Natural keys (external IDs, refs) — a unique index, so imports do not create duplicates.
- Bulk operations (importing thousands of rows) — in batches via `insertOnDuplicate()` /
  `insertMultiple()` inside a transaction, not `save()` per model.
- Columns added to `quote_address`/`quote` that must reach the order need
  columns in `sales_order_*` and `etc/fieldset.xml` (or explicit copying in an observer/plugin).
- `varchar` lengths — with headroom for the external service's real data.

## Admin

- `etc/acl.xml` with the module's resources; `system.xml` section/group with `<resource>`;
  controllers — the `ADMIN_RESOURCE` constant; menu — the same resource.
- POST controllers implement `HttpPostActionInterface` (form key check comes for free).
- Labels and comments in `system.xml` — English sources with `translate="label comment"`.
- Grids/forms — UI components; ko templates — `view/adminhtml/web/template/` (singular).

## Storefront

**General:** logic lives in PHP services; the storefront (Luma, GraphQL, Hyvä) only displays
and calls them. The same business logic is not duplicated in JS.

**Blocks and ViewModels (Luma and admin):**
- Data for a `.phtml` is prepared by a **ViewModel**, not by a custom block class. The block is the
  standard `Magento\Framework\View\Element\Template`; the ViewModel is passed as a layout argument:
  `<argument name="view_model" xsi:type="object">Acme\X\ViewModel\Something</argument>`.
  In the template: `/** @var \Acme\X\ViewModel\Something $viewModel */ $viewModel = $block->getData('view_model');`.
- A ViewModel lives in `ViewModel/`, implements `Magento\Framework\View\Element\Block\ArgumentInterface`
  (without it layout throws `UnexpectedValueException`), extends nothing, gets dependencies
  through the constructor. It is thin: it calls services and formats for output, no business logic.
- **The object is shared:** layout creates it via `ObjectManager::get()` — one instance per request
  for every block that references it. Do not keep state in properties (the current product,
  "already computed for this block") — pass it as a method argument: `getLabel(ProductInterface $product)`.
- A custom block class only when there is no other way: block caching (`getCacheKeyInfo()`, `getIdentities()`),
  overriding `_toHtml()`/`_prepareLayout()`, widgets (`BlockInterface`), standard
  admin classes (form buttons via `ButtonProviderInterface`, `Widget\Grid`).
- Do not render personal data (customer name, cart, linked accounts) from a ViewModel on a cacheable page:
  the FPC will serve it to another customer. Such data goes through customer-data sections (JS)
  or a separate non-cacheable request. `cacheable="false"` on a block disables the FPC for the whole page —
  use it only on pages that are not cached anyway (account, checkout, token pages).
- A Hyvä compat package reuses the same ViewModels (`$viewModels->require(...)`), so everything
  the templates need must be reachable through ViewModels, not through methods of a custom block.

**Luma (Knockout/UI components):**
- Data flows through observables and component `imports/exports/links`, not through
  `$('[name=...]')` and manual DOM poking.
- Templates — `view/frontend/web/template/*.html` (singular).
- Errors — through `messageList`/`errorProcessor`, not `alert()`.
- No inline styles; CSS/LESS — in `view/frontend/web/css/source/_module.less`.
- Third-party JS libraries — only if unavoidable; keep the licence, do not ship unused
  files (another library's images etc.).
- REST endpoints return structures (DTOs/arrays described in the interface), not a JSON string
  inside JSON. Anonymous endpoints have a response size limit.

**GraphQL:** `etc/schema.graphqls`, resolvers in `Model/Resolver/`, which only call services.
The `magento/module-graph-ql` dependency goes into composer.json `require`.

**Hyvä:** a separate compat package `<vendor>/module-<slug>-hyva` (module `<Vendor>_<Module>Hyva`)
in its own repository. The main module must not reference Hyvä/Magewire classes:
`setup:di:compile` fails on stores without Hyvä.

## Strings and translations

- Source strings are in English: in PHP `__('Text')`, in JS `$t('Text')`,
  in templates `i18n: 'Text'` / `<!-- ko i18n: ... -->`, in XML `translate="label"`.
- Translations — `i18n/<locale>.csv` (e.g. `uk_UA.csv`, `de_DE.csv`) for the locales the module targets.
  CSV format: `"Source","Translation"`, inner quotes escaped by doubling.
- If the module needs a **data** language (names from an external directory), derive it from
  the store locale (`general/locale/code`) with an option to override it in a setting.

## Comments and in-code documentation

- **English** only.
- PHPDoc on **every method except `__construct`**: a one-line description, a blank line,
  `@param TypeHint $name` for each parameter, `@return TypeHint` (an explanation may follow the type:
  `@return Result|bool false hides the carrier`). `mixed` — only if it really is anything.
  `@throws` — one per checked exception. API interfaces (`Api/*Interface.php`) — strictly.
- Class names in PHPDoc (`@param`, `@return`, `@throws`, `@var`, array shapes) and in code — **short, with a `use`
  import**, the same way in every file: `use Magento\Framework\Exception\LocalizedException;` +
  `@throws LocalizedException`, not `@throws \Magento\Framework\Exception\LocalizedException`. Add the `use` even
  when the class appears only in a docblock. Exceptions:
  - service contracts (`Api/*Interface.php`, `Api/Data/*Interface.php`): `@param`/`@return` types fully qualified,
    as in core — web API and code generation read them;
  - `.phtml` templates (no namespace): `@var \Magento\Framework\View\Element\Template $block`;
  - global PHP classes stay as they are: `\Exception`, `\Throwable`, `\DateTime`.
- Write about constraints and the non-obvious "why" ("API returns at most 500 rows per page"),
  do not retell the code.
- No development history ("fixed", "previously", dates, "decided to"), no mentions of
  AI/Claude, nothing specific to the local store or infrastructure.

## composer.json

- `name`: `<vendor>/module-<slug>` (if the module already has a name published on Packagist — keep it).
- No `version` field — the version comes from the git tag.
- `license`: `["MIT"]` (or the vendor's licence); `authors` and `support` (issues/source) point to the
  GitHub repository `magento2-<slug>`.
- `require.php`: `">=8.1"` (or higher if needed).
- `require` lists **only Magento modules actually used**. The minimum Magento version is expressed as
  a lower bound on `magento/framework`: 2.4.4 → `>=103.0.4`, 2.4.5 → `>=103.0.5`,
  2.4.6 → `>=103.0.6`, 2.4.7 → `>=103.0.7`, 2.4.8 → `>=103.0.8`;
  for other `magento/module-*` — `*`. It must match the requirement stated in README.
- `keywords` — for Packagist search (English, relevant).
- `etc/module.xml` `<sequence>` — modules whose tables/config/classes must exist before this one
  is installed; every module listed there is also in composer `require`, and vice versa
  for `magento/module-*` dependencies.
