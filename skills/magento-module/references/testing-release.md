# Tests, verification, release

## Unit tests

- `Test/Unit/` mirrors the module's structure: `Model/Config.php` → `Test/Unit/Model/ConfigTest.php`.
- `declare(strict_types=1);`, typed properties for mocks,
  `setUp(): void`. Helpers such as `givenValues(array $map)` to set up `ScopeConfigInterface`.
- Mock **interfaces**, not concrete classes, especially ones that depend on the environment version
  (e.g. not `Elasticsearch8\...\Client` but `AdvancedSearch\Model\Client\ClientInterface`) —
  otherwise the test will not run on another Magento version.
- External API — mock the client; separately test parsing of real response samples
  (stored as fixtures in `Test/Unit/_files/`, without keys or personal data).
- A test for every bug found: first a failing test, then the fix.
- Run from the Magento root:

```bash
vendor/bin/phpunit -c dev/tests/unit/phpunit.xml.dist app/code/<Vendor>/<Module>/Test/Unit
```

## Static checks

```bash
php -l <file>                                                    # syntax of every changed PHP file
vendor/bin/phpcs --standard=Magento2 app/code/<Vendor>/<Module>  # Magento coding standard
vendor/bin/phpstan analyse app/code/<Vendor>/<Module>            # if configured in the project
bin/magento setup:di:compile                                     # DI, plugins, generation
```

`setup:di:compile` and `setup:upgrade` change the installation's state (generated/, DB) — fine in a sandbox,
but warn the user if they did not ask for it.

## Live verification

- Storefront and data — a CLI script with a bootstrap (see gotchas.md) or `curl` against the storefront/REST/GraphQL.
- Anything that needs an admin login — instructions for the user: which page to open, what to click,
  what should happen.
- Before saying "it works" — show the command/test output. Not verified — say so plainly.

## Review

Run the `magento-reviewer` agent (or the project's own code-review agent) on the changed files before committing.
Check its suggested fixes against Magento core before applying them (the agent may
suggest "let it throw" where that is worse — see mview in gotchas.md).

## Release checklist

1. Tests pass, `di:compile` passes, phpcs has no errors — output shown.
2. `composer.json`: no `version`, correct `require` (Magento lower bound matches README), `keywords`, `support`, `license`.
3. `README.md` (English): what it does, requirements, installation via composer and manually,
   configuration, how it works, troubleshooting, author, licence. Screenshots — in `docs/` or `images/`.
4. `CHANGELOG.md`: a section for the new version with Added/Changed/Fixed/Removed;
   breaking changes and security fixes called out explicitly.
5. `LICENSE` — current year, correct author.
6. Nothing specific to the local store: grep the module for the local dev and production hostnames
   and other local identifiers, e.g. `grep -rniE 'dev\.example|shop\.example' app/code/<Vendor>/<Module>`
   (demo links in README — the user's decision).
7. Version by semver: fixes → patch, new features → minor, breaking changes → major.
   Propose a version; the user decides.
8. Prepare for the user:
   - the commit message (one English line, no AI attribution, nothing store-specific);
   - tag commands: `git tag vX.Y.Z && git push origin vX.Y.Z`;
   - for the first release — Packagist steps: packagist.org → Submit → repository URL →
     enable the GitHub auto-update hook.
9. For a major version: the old version's branch (`1.x`) is created and pushed **before** the new one is merged.

Unless the user asks otherwise, the user commits, tags and pushes.
