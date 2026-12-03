# Designing interfaces

Interfaces (`Api/*Interface`, `Api/Data/*Interface`) are the module's "contract" with the rest of the world:
the storefront, the admin, GraphQL, the Hyvä package and other modules. The code behind an interface can be
rewritten at any time, but changing the contract after a release hurts — only in a major version.
So interfaces are discussed with the user **before the code**, as a separate design section,
and recorded in the spec.

## When

- New module — always, after the "Data" section and before "Logic".
- Major version — always; for each old interface: keep / change / drop.
- Feature in an existing module — if a new interface appears or an existing signature changes.

## How to run the discussion

1. **Map first, details second.** Show the list of interfaces as one table: what the contract is,
   who calls it, who implements it. Get a "yes" on the set before writing out methods.

   | Interface | Purpose (one sentence) | Called by | Implementation |
   |---|---|---|---|
   | `Api/CitySearchInterface` | Find cities by the beginning of the name | Luma checkout (REST), GraphQL, Hyvä | `Model/Directory/CitySearch` |

2. **Then one interface (or a small group of related ones) at a time.** For each:
   - **Purpose** — which problem it solves, in plain words; what it deliberately does *not* do.
   - **Callers** and in which situation (storefront while typing, cron, admin button).
   - **Methods** — full PHP signatures with docblock types, and under each method one or two sentences:
     what it does, what it returns in the empty case, which exceptions it throws and when.
   - **Public or not** (`@api`) — do we promise stability to other modules.
   - **Open questions** — where the user has to decide, with options and a recommendation.

   Example:

   ```php
   /**
    * @api
    */
   interface CitySearchInterface
   {
       /**
        * Find cities whose name starts with the query, in the store's data language.
        *
        * @param string $query Beginning of the city name, at least 2 characters
        * @param int $limit Max results, 1..50
        * @return \Acme\NovaPoshta\Api\Data\CityInterface[]
        */
       public function search(string $query, int $limit = 20): array;
   }
   ```
   `search()` — searches by the beginning of the name in the store's language; fewer than 2 characters → an empty array
   (not an exception), so the storefront does not handle an error on every keystroke.

3. **After approval** — the interfaces go into the spec ("Interfaces" section) exactly as
   agreed. The implementation must match them; any deviation is a reason to go back to the user.

## Design rules

**Purpose and boundaries**
- One interface — one responsibility. "Find cities" and "save a city" are different interfaces
  if different parties call them (storefront vs import).
- An interface describes *what*, not *how*: no HTTP, JSON, SQL, sessions or Knockout in its name and methods.
  A method returning a JSON string for a particular JS is a sign that storefront logic leaked into the contract.
- Internal classes that nobody outside calls do not need an interface in `Api/`.
  An interface is needed where there is a consumer outside the class or a need for substitution (tests, preference).

**Names for integrations with an external service**
- Entities and sections are named **the same as in the external API** across all layers: library,
  module interfaces, tables, classes. Example: Nova Poshta calls a waybill `InternetDocument`,
  a sender `Counterparty`, a delivery type `ServiceType` → `InternetDocumentApiInterface`,
  `Data\InternetDocumentInterface`, a `service_type` field with values from the API.
  One word from the service's documentation to the code — less confusion. For existing tables and
  interfaces ask the user what exactly to rename.
- An opaque name is explained with **one line in the docblock** in English
  ("Waybill created via API"), while texts for people (admin, storefront) are human-readable,
  through i18n. A name in code ≠ a label in the UI.
- Exception — codes already published by an old version (shipping method codes, config paths):
  they are not renamed for the sake of consistency.
- Do not take a name that clashes with another Magento entity in a different sense
  (`Customer`, `Shipment`, `Order`) — even if the service uses it; prefix it with the service name instead.

**Typical kinds and method names (as in Magento core)**

| Kind | Name | Methods |
|---|---|---|
| Entity storage | `XRepositoryInterface` | `save(XInterface)`, `getById(int)`, `getList(SearchCriteriaInterface)`, `delete(XInterface)`, `deleteById(int)`; with a natural key — `getByRef(string)` |
| Action / process | `XManagementInterface`, `XServiceInterface` or a verb (`ShipmentCreatorInterface`) | business verbs: `create()`, `cancel()`, `estimate()` |
| Storefront search | `XSearchInterface` | `search(string $query, int $limit)` |
| Data | `Api/Data/XInterface` | getters/setters + field name constants (`const REF = 'ref'`) |
| Result list | `Api/Data/XSearchResultsInterface` | `getItems()`/`setItems()` on top of `SearchResultsInterface` |

**Signatures**
- Full types in PHP **and** in the docblock (`@param`, `@return`, `@throws`) — Web API and GraphQL
  serialise by docblocks: without `@return \Vendor\Api\Data\XInterface[]` REST will not return an array of objects.
- Exceptions: "not found" — `NoSuchEntityException`; an error that can be shown
  to the user — `LocalizedException`; an external service failure — the module's own exception.
  For each method decide: empty result or exception — and write it down.
- Do not return associative arrays of undescribed shape — only DTO interfaces or scalars.
- Methods called anonymously from the storefront take a limit and validate it.

**Extensibility and stability**
- A data interface that other modules may want to extend inherits
  `ExtensibleDataInterface` and has `getExtensionAttributes()/setExtensionAttributes()`.
- `@api` goes only on what we are ready not to break until the next major version.
  Fewer public interfaces, but stable ones.
- Adding a method to an `@api` interface is also a breaking change for those who implement it.
  New behaviour — a new interface or a new optional argument.

## Checklist before showing it to the user

- Every interface has a one-sentence purpose and a known caller.
- No duplicate interfaces or "just in case" methods.
- For every method it is decided: empty result or exception.
- All types are given in PHP and docblock; no JSON strings or undescribed arrays.
- It is marked what is `@api` and what is internal.
- For a major version — a decision for every old interface and what breaks in other people's code.
