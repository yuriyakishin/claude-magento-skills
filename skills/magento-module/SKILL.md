---
name: magento-module
description: Development standard for Magento 2 modules (app/code/<Vendor>/<Module>): creating a new module, adding a feature, auditing and refactoring an old module, rewriting it as a new major version, designing service contracts, unit tests, security review, and preparing a release on GitHub/Packagist. Use this skill whenever the task touches Magento 2 module code — even if the user just says "make a module", "add to the module", "review the module", "refactor", "new major version", "release it", names a module (Vendor_Module), or opens a file under app/code. Do not use it for store content/configuration changes in the admin, for themes without a module, or for non-Magento PHP.
---

# Magento 2 module development

This skill is a shared standard so that every new module does not have to be discussed from scratch.
It defines the **workflow** and the **standards**; decisions about one specific module live in
that module's spec (`docs/specs/`) and its `CLAUDE.md`.

## Working with the user

- Plain language. For a new concept — a short analogy; for "how will we do it" questions —
  concrete details right away: file path, format, command, sample output.
- **Do not commit, tag, `git init` or push unless the user asks.** Prepare the changes and
  propose a commit message (one line, English). No AI attribution (Co-Authored-By etc.) anywhere.
- Show code **in full** (a whole file or method), not a fragment with "…" or "same as X".
- Do not do things that need an admin login yourself (creating admin users, checking pages
  as a logged-in admin) — give the user a short checklist of what to verify.
- Treat every module as a **public package** that other stores will install. The local site is
  a sandbox. Judge quality as "good for a public package", not "good enough for this site".

## Pick the scenario

| Task | What to do | Details |
|---|---|---|
| New module | Spec → approval → plan → scaffold from `assets/scaffold/` → code in stages | `references/workflow.md` |
| New feature in an existing module | Read the module, its `CLAUDE.md` and specs → short design in chat (or a spec if the feature changes the architecture) → approval → code + tests | `references/workflow.md` |
| Audit / review of an old module | Read **every** file → report by checklist with `file:line` | `references/audit-refactor.md` |
| New major version of an old module | Audit → compatibility decisions → spec "keep / drop / rewrite / add" → staged plan | `references/audit-refactor.md`, `references/workflow.md` |
| Interface design (purpose, methods, signatures) | Interface map → one at a time: purpose, callers, methods with signatures and behaviour → approval → into the spec | `references/interface-design.md` |
| Security review / fixing a vulnerability | Step-by-step attack scenarios, the whole vulnerability class, review by an agent + `/security-review` | `references/security.md` |
| Tests, verification, release | Unit tests, CLI bootstrap, phpcs/phpstan, release checklist | `references/testing-release.md` |

Before writing any code, read `references/code-rules.md`.
For code that touches login, accounts, tokens, money, files or anonymous endpoints —
and for any review or audit — go through `references/security.md`.
When writing plugins, indexers, UI components, blocks and ViewModels, shipping/payment
methods, data import, or code that reads/writes catalog attributes outside the admin area —
check `references/gotchas.md`: these are traps that have already bitten.

## Do not start without

1. **Understand first, then write.** Read the existing code, the module's `CLAUDE.md` and its specs.
   For a new module — a spec and the user's approval first, code second. Do not start
   implementing until the user has explicitly said "yes" to the design.
2. **One question at a time.** When clarifying requirements, ask questions one by one, with
   options and your recommendation first. Do not dump a menu on a topic the user has not explored yet.
3. **Split big work into stages.** If the module consists of several independent parts
   (e.g. directory, rate calculation, checkout, admin), the spec describes the whole,
   and the implementation plan goes in stages, each of which can be released.
4. **Nothing specific to the local store in shipped code.** Not in code, comments,
   test mocks, README or commits: no real attribute codes, category names, hosts,
   versions of the search engine/PHP installed here. Test: "would this line be true on
   someone else's Magento 2.4.6 install?".
5. **Interfaces before code.** The set of `Api/` interfaces, their purpose and methods are
   discussed with the user as a separate design section and recorded in the spec
   (`references/interface-design.md`). The implementation does not deviate from the agreed
   signatures without a new discussion.
6. **Compatibility with existing installs.** Module name, config paths, shipping/payment
   method codes, table names are the "address" other databases know the module by.
   Change them only with a migration and only deliberately (see `audit-refactor.md`).

## Standards in one line each (details in code-rules.md)

- PHP 8.1+, `declare(strict_types=1);`, constructor property promotion, `readonly` where possible.
- Service contracts in `Api/`, DTOs via `Api/Data/*Interface` + `*InterfaceFactory`, no `new` for DTOs/models outside tests.
- Depend on interfaces; no ObjectManager; no sessions inside services.
- Template data comes from ViewModels (`ArgumentInterface`, stateless), not from custom block classes.
- Config is read at call time with store scope, not in the constructor.
- Secrets via `Magento\Config\Model\Config\Backend\Encrypted`; never logged.
- Schema — `db_schema.xml` + `db_schema_whitelist.json`; data — data patches.
- UI strings — English sources + `i18n/*.csv`.
- Code comments — **English only**, short, about constraints and the non-obvious "why";
  no development history, dates, decisions or AI mentions.
- Casts without a space: `(int)$x`.
- Class names short via `use` everywhere, PHPDoc included (`@throws LocalizedException`); fully qualified only
  in `Api/` interface `@param`/`@return` and in `.phtml` `@var`.

## Where module knowledge lives

- `docs/specs/YYYY-MM-DD-<topic>-design.md` — the agreed design. Source of truth for decisions.
- `docs/plans/YYYY-MM-DD-<topic>-plan.md` — step-by-step implementation plan.
- The module's `CLAUDE.md` — overall picture and current state, links to specs.
- `README.md` — for package users, **in English**.
- `CHANGELOG.md` — user-visible changes per release, in English.
- Other `*.md` files stay out of git (see the `.gitignore` template) — they are working documents.
  Specs, plans and `CLAUDE.md` may be in the user's language.

## Scaffold for a new module

Templates live in `assets/scaffold/`. Placeholders:

| Placeholder | Example |
|---|---|
| `{{Vendor}}` | `Acme` (PHP namespace and first part of `Acme_NovaPoshta`) |
| `{{vendor}}` | `acme` (composer vendor; package `{{vendor}}/module-{{slug}}`) |
| `{{Module}}` | `NovaPoshta` (second part of `Acme_NovaPoshta`) |
| `{{slug}}` | `nova-poshta` (kebab-case; repository `magento2-{{slug}}`) |
| `{{Title}}` | `Nova Poshta Shipping` (README heading) |
| `{{Description}}` | one English sentence for composer/README |
| `{{AuthorName}}`, `{{AuthorEmail}}`, `{{GithubUser}}` | taken from existing modules of the same vendor or asked once |
| `{{Year}}` | current year |

Copy the files, fill in the values, drop `.tpl` from the names (`gitignore.tpl` → `.gitignore`,
`gitattributes.tpl` → `.gitattributes`). Fill dependencies in `composer.json` and `module.xml`
according to actual use, not "just in case"; keep them in sync (see `code-rules.md`, composer.json).
If the vendor already has modules, copy their author/support data and conventions instead of inventing new ones.
