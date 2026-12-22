# Known Magento traps

Each trap is a real bug found in real modules. Format: symptom → cause → the right way.

## Plugins and indexers

**A plugin runs twice.**
Symptom: the plugin fires twice for one action.
Cause: inside an intercepted class `$this` is the Interceptor. If `executeList()` calls
`$this->execute()` internally, plugins on `execute()` fire once more.
Right way: plug only into the innermost method of the chain.

**Mview `execute()` threw an exception — all indexers stopped.**
Cause: `Magento\Framework\Mview\Processor::update()` iterates over all views without a try/catch per view.
One exception blocks the update of every following indexer on every cron run.
Right way: in `execute($ids)` catch, log and put the IDs back into your changelog
(so they are picked up next time). `executeFull()`, on the contrary, must throw —
so that `indexer:reindex` reports the error. The view version only advances on a normal return.
Do not take the advice "just let it throw" on faith — check the loop in core.

**An EAV collection filters by the wrong store.**
Right way: call `setStoreId()` **before** `addFieldToFilter()` on EAV attributes —
the store-level join uses the store ID at the moment the filter is added.

## Catalog data (EAV, store scope)

**Saving an empty value deletes it — in every store view.**
Symptom: an "update" with an empty or whitespace-only string removes the stored attribute value;
for categories it disappears from all store views, not only the one being edited.
Cause: core treats `''` as empty for varchar/text and `AbstractEntity::saveAttribute()` then runs a
DELETE. The category resource's value row is not keyed by `store_id` (only the product resource adds
it), so the DELETE hits every store. `trim()` does not remove U+00A0/U+3000, so a "non-empty" check
before normalizing lets them through; `preg_replace('/\s+/u', ' ', ...)` does remove them.
Right way: normalize first, then reject empty values; never pass user input to `saveAttribute()` without
that check.

**A "store view" write changes the whole website or every store.**
Cause: merchants can switch an attribute's scope to Website or Global in the admin. `_saveAttributeValue()`
then writes one row per store view of the website, or store 0.
Right way: before a store-view write, check `$resource->getAttribute($code)->isScopeStore()` and refuse
(or say what scope was actually written). In single-store mode core always writes store 0.

## UI components, blocks and Knockout

**The template does not load, the component is silently empty.**
Symptom: a 404 in the console on `.../template/<name>.html` and `Failed to load the "..." template`.
Cause: the loader always turns `'Vendor_X/name'` into `Vendor_X/template/name.html` (singular).
Right way: `view/*/web/template/`, not `templates/`. (`Magento_Ui/templates` is a one-off core alias.)

**Ambiguous column in a grid with a join.**
Right way: in the collection's `_construct()` set `$this->_map['fields']['col'] = 'main_table.col';` —
both filtering and sorting use this mapping. Example: `Magento\Cms\Model\ResourceModel\Page\Collection`.

**A ViewModel shows data from another block.**
Symptom: in a product list every card shows the same label/price from the ViewModel.
Cause: an `xsi:type="object"` layout argument is fetched via `ObjectManager::get()` by default
(`View\Layout\Argument\Interpreter\DataObject`) — one instance for the whole request; a value
stored in a property on the first call is seen by every block.
Right way: a stateless ViewModel, everything it needs passed as method arguments.

**A block moved in layout silently disappears.**
Symptom: after `<move element="x" destination="y" as="alias"/>` the moved block is not on the page; no error, no log.
The same happens to a new block declared with `as="..."` when its parent already has a child with that alias.
Cause: with an alias, `View\Layout\GeneratorPool::moveElementInStructure()` calls `unsetChild($element, $alias)`,
which treats the element as the *parent*, so the old parent link is not removed; attaching to the new parent fails
and the block is left without a parent.
Right way: do not take an alias that is already in use. When a core template prints only named children
(`getChildHtml('order_info')`) and has no spot for yours, add an `afterToHtml` plugin on that core block that
prepends/appends your block's HTML — only when `getNameInLayout()` matches and the layout has your block,
so other pages using the same block class stay untouched. Check the result in the generated structure
(`$layout->getParentName('name')`), not in the merged XML.

**"Clear ui_bookmark"** is a common false lead: a bookmark stores columns/filters/paging,
not the list of components. Read the saved `config` first, then decide.

## Checkout, shipping, payment

**The sender's city instead of the customer's.**
In `RateRequest`, `getOrigCity()` is the store's warehouse city (Shipping Settings → Origin),
`getDestCity()` is the customer's. Rate calculation uses `dest*`.

**A carrier reads data from the session.**
`checkoutSession->getQuote()` in `collectRates()` breaks admin orders, REST/GraphQL and multi-store.
Everything needed is in `RateRequest` (`getAllItems()`, `getPackageWeight()`, `getBaseSubtotalInclTax()`,
`getDestCity()` etc.); anything missing — through address extension attributes.

**A `0` price in a setting does not work.** `empty("0") === true` — see code-rules.md.

**Custom shipping address fields are overwritten by the customer's saved address.** With an address-book
address, `ShippingAddressManagement::assign()` calls `importCustomerAddressData()` — and it does so **on every
cart save through the repository**, not only at the shipping step. Street/city/postcode written by the module
revert to the saved ones. Right way: an after-plugin on `Quote\Address::importCustomerAddressData()` that
re-applies the fields while the saved address's city matches the selected one. Test as a registered customer
with an address book — a guest does not reproduce it.

**Totals when the payment method changes.** Luma does not recalculate totals when a payment method is selected
(for a guest it sends nothing). `PUT …/selected-payment-method` fails for methods that need data (Purchase Order).
Own service: check that the code is in `PaymentMethodManagement::getList()`, `getPayment()->setMethod()`, save through
the repository (it collects totals). `Payment::importData()` itself calls `collectTotals()` — a separate
recalculation plugin is not needed.

**`getAllowedMethods()`**, per the `CarrierInterface` contract, returns `['code' => 'Title']`,
not a list of codes.

**`getExtensionAttributes()` may return `null`** — check before calling methods on it.

**Fields from quote_address did not reach the order.** You need columns in `sales_order_address` and
`etc/fieldset.xml` (`sales_convert_quote_address` → `to_order_address`) — **but for an address that is not enough**
(verified on 2.4.9): `Quote\Address\ToOrderAddress::convert()` maps the data through
`DataObjectHelper::populateWithArray()`, which sets only fields that have setters in `OrderAddressInterface`;
custom columns are silently lost. You need an after-plugin on `ToOrderAddress::convert()` that copies the columns
with `setData()`. Verify by placing a real order, not only with the cart.

**Shipping/payment method codes** are stored in old orders (`shipping_method = carrier_method`).
Renaming them breaks the display of and reports on old orders.

## Import and cron

**Importing tens of thousands of rows takes hours.**
Cause: `array_search(..., array_column(...))` inside a loop (O(n²)) and `save()` per row.
Right way: an index by key (`$byRef[$ref] = $row`), `insertOnDuplicate()` in batches of 500–1000,
deletion of records that no longer exist in the external source.

**Cron fails where the console works.** Typically: an error check inside
`if ($callback)` — the console has a callback, cron does not. Handle errors regardless
of whether there is output.

**Cron runs in the default scope.** Settings set only at store view level
(e.g. an API key) are not visible to cron by default — iterate over stores explicitly or read default.

## Web API

**JSON inside JSON.** If a service method returns a `string` with `json_encode(...)`, REST returns
a quoted string and JS has to parse it twice. Return a DTO/array with a described type.

**An anonymous endpoint without a limit** may return thousands of rows for a two-letter query — set a limit.

## Declarative schema

**A column or table was removed from `db_schema.xml` but stays in the DB.**
Cause: Magento only drops what is listed in the module's `db_schema_whitelist.json`.
For old modules without a whitelist (or when it was not regenerated) the drop silently does not happen.
Right way: before changing the schema, generate the whitelist from the **old** schema, then change
`db_schema.xml` and generate again — the command merges into the existing file rather than overwriting it,
so the old objects stay on the "allowed to drop" list:
`bin/magento setup:db-declaration:generate-whitelist --module-name=<Vendor>_<Module>`.
Check: `bin/magento setup:upgrade --dry-run=1` and the log `var/log/dry-run-installation.log`.

## Miscellaneous

**`routes.xml` with the wrong module name case** (`Acme_Novaposhta` instead of `Acme_NovaPoshta`)
silently does not work. If there are no controllers, the file is not needed at all.

**`debug_backtrace()`**: a frame's `class`/`function` is the callee, `file`/`line` is the call site.
Code that reads it the other way round is a bug.

**A private method with the name of a parent's public method** is a fatal error when the class loads,
and for a console command the whole `bin/magento` dies. Seen with `run()` in a subclass of
Symfony `Command` and `formatTime()` in a block (it exists in `AbstractBlock`). Before naming
a helper method in a subclass of a Magento/Symfony class, `grep "function name("` in the parents.

**`bin/magento config:show <path>`** only knows paths from `system.xml`; a default value
from `config.xml` without an admin field gives "path doesn't exist". Check through `ScopeConfigInterface`
in a CLI bootstrap.

**A new cache type (`etc/cache.xml`) is disabled after `setup:upgrade`** (`cache:status` → `0`, verified on 2.4.9).
Code using it works but caches nothing until an admin enables the type. For a public package: a data patch
that enables the type via `Magento\Framework\App\Cache\Manager::setEnabled([TYPE], true)`, or a line in README.

**`final class` is a Magento2 phpcs error** ("Final keyword is prohibited"): even for constant classes
and static helpers write plain `class`.

## Verifying without a browser or login

Admin/UI changes can be verified with a script in a scratch directory:

```php
<?php
use Magento\Framework\App\Bootstrap;
require '/path/to/magento/app/bootstrap.php';
$bootstrap = Bootstrap::create(BP, $_SERVER);
$om = $bootstrap->getObjectManager();
$om->get(\Magento\Framework\App\State::class)->setAreaCode('adminhtml');
// call a service/DataProvider directly, or build the real component tree:
$component = $om->get(\Magento\Framework\View\Element\UiComponentFactory::class)->create('listing_name');
$component->prepare();
```

Notes for such scripts:
- `setAreaCode()` does not load the area's `di.xml`, so its plugins do not run. Add
  `$om->configure($om->get(\Magento\Framework\ObjectManager\ConfigLoaderInterface::class)->load('adminhtml'));`
- If `generated/metadata/` exists (after `setup:di:compile`), Magento reads the compiled DI config even in
  developer mode: a **new** plugin or preference does nothing until `bin/magento setup:di:compile` is run again.
- A bare layout has no page layout, so containers like `content` do not exist. To check block order, add a stand-in
  first: `$layout->getUpdate()->addUpdate('<container name="root"><container name="content"/></container>');`,
  then `load(['your_handle'])`, `generateXml()`, `generateElements()` and read `getChildNames('content')`.

The script is read-only: it writes nothing to the DB and creates no admin users or test entities
unless the user has allowed it.
