# Auditing and refactoring an old module

## 1. How to audit

1. **Read everything.** `find <module> -path '*/.git' -prune -o -type f -print` → read every
   own file: PHP, XML, JS, templates, i18n, README. Third-party libraries bundled in the module — only
   version and licence. No conclusions from a sample.
2. **Environment.** Which Magento/PHP versions are installed here (`vendor/magento/framework/composer.json`,
   `php -v`), whether the module is enabled (`app/etc/config.php`) — this determines what could be verified live.
3. **History and audience.** `git log`, stars/forks/issues (`gh api repos/<owner>/<repo>`),
   whether the package is on Packagist. Open issues are a free list of users' pain points.
4. **Go through the checklist** (below) and write the report.

## 2. Checklist

**Metadata:** `composer.json` (PHP/Magento constraints, `version`, licence, extra/missing
dependencies), `module.xml` (`sequence` matching actual use), `registration.php`.

**Correctness:** inverted conditions, `empty("0")`, `null` from `getExtensionAttributes()`,
`return` in the wrong branch, `$this` in JS callbacks, wrong array keys, swallowed errors.

**Architecture:** sessions in services; config in the constructor; a `preference` to a class that
does not implement the interface; model `load()/save()`; ObjectManager; JS logic duplicating PHP;
a repository that formats JSON for the storefront.

**External APIs:** timeouts, error parsing, caching, behaviour when the service is down.

**Data:** unique indexes, `db_schema_whitelist.json`, column lengths, transfer to the order
(`fieldset.xml`), import (speed, deletion of stale rows), cron scope.

**Security:** full checklist — `references/security.md` (accounts and linking, tokens,
limits, endpoints, data). Minimum: ACL, `obscure`+`Encrypted` for keys, escaping
in templates, anonymous endpoints, SQL through bind.

**Storefront:** custom block classes that only feed data to a template (→ ViewModel),
state in ViewModel properties, personal data on cacheable pages, unnecessary `cacheable="false"`,
jQuery hacks instead of bindings, `alert()`, inline styles, hard-coded non-English strings
instead of `$t()`, unused assets, Hyvä/GraphQL support.

**Small stuff:** strict_types, types, dead code, debug code, copy-pasted names in di.xml,
README (outdated versions, installation method), CHANGELOG.

## 3. Report format

```
## 🔴 Bugs (wrong behaviour now)
1. **Short name of the problem.** `path/file.php:line` — what is wrong.
   Scenario: concrete input → wrong result.

## 🟠 Architecture (why not to patch in place)
## 🟡 Storefront
## 🟢 Small stuff and style
## What I propose
```

Every finding has a `file:line` and a verified scenario. No "maybe" without evidence.
At the end — a recommendation (patch or rewrite) and 2–3 questions for the user without answers to which
the design cannot continue.

## 4. New major version: compatibility rules

Analogy: a module has an "address" by which other stores' databases know it. If the address does not
change, `composer update` goes through without losses. The address is:

| What | Where it is stored at the user's | Rule |
|---|---|---|
| Module name `Vendor_X` | `setup_module`, `app/etc/config.php` | do not change |
| Composer package name | stores' `composer.json` | do not change if the package is published on Packagist; if it is not — it may be brought to `<vendor>/module-<slug>` |
| Config paths `section/group/field` | `core_config_data` | keep; renaming — a data patch that moves the values |
| Carrier/payment/method codes | `sales_order.shipping_method`, `sales_order_payment.method` | do not change; new methods get new codes |
| Tables and columns | DB | keep, or rename declaratively with data transfer: table — `onCreate="migrateDataFromAnotherTable(old_table)"`, column — `onCreate="migrateDataFrom(old_column)"`; test on a copy of the DB |
| Public `Api/` interfaces | other modules' code | may change only in a major version, with a CHANGELOG note |
| REST/GraphQL URLs | stores' frontends | keep the old ones for one version marked deprecated, or explicitly announce their removal |

**Git:** the old code goes to a `1.x` branch (support for old Magento versions), the new version to the main branch,
tag `vX.0.0`. Same repository: stars, forks, links and issues stay.

## 5. Major version spec: the "what we take from the old one" section

For each part of the old module one of four decisions, with the reason:

- **Keep as is** — the idea and interface are right (e.g. "local copy of the directory").
- **Keep the idea, rewrite the code** — e.g. import: same idea, but in batches and deleting stale rows.
- **Drop** — dead code, duplicates, workarounds for bugs that are gone, unnecessary libraries.
- **New** — what did not exist.

Format as a table: part → decision → reason → what happens to users' data.
