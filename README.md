# Magento 2 Skills for Claude Code

A [Claude Code](https://claude.com/claude-code) plugin with skills for developing Magento 2 modules.

## What's inside

| Skill | When it triggers |
|---|---|
| `magento-module` | Creating a new module, adding a feature, auditing/refactoring an old module, designing service contracts, tests, security review, preparing a release |

The skill gives Claude a shared standard for Magento 2 module work: a workflow
(spec → approval → plan → code → verification), code rules, a list of real Magento traps
with symptoms and fixes, a security checklist, and templates for a new module.

```
skills/magento-module/
├── SKILL.md                    # entry point: scenarios and core rules
├── references/
│   ├── workflow.md             # workflow: spec → plan → code → verification
│   ├── code-rules.md           # code rules (PHP, Magento, storefront, DB, composer)
│   ├── gotchas.md              # known Magento traps with symptoms
│   ├── interface-design.md     # designing Api/ interfaces: purpose, methods, signatures
│   ├── audit-refactor.md       # auditing an old module and upgrading without breaking installs
│   ├── security.md             # security checklist: accounts, tokens, endpoints, data
│   └── testing-release.md      # tests, verification, release checklist
└── assets/scaffold/            # templates for a new module (composer.json, module.xml, README, ...)
```

## Installation

### As a plugin (recommended)

In Claude Code:

```
/plugin marketplace add yuriyakishin/claude-magento-skills
/plugin install magento-skills@magento-skills
```

### As a personal skill

```bash
git clone https://github.com/yuriyakishin/claude-magento-skills.git ~/claude-magento-skills
ln -s ~/claude-magento-skills/skills/magento-module ~/.claude/skills/magento-module
```

Use one of the two options, not both — otherwise the skill is listed twice.

## Usage

The skill triggers on its own when a task touches Magento 2 module code: "create a module that…",
"review app/code/Acme/Shipping", "prepare the 2.0.0 release", or opening a file under `app/code`.
You can also call it explicitly with `/magento-module`.

The scaffold templates use placeholders for the vendor and author (`{{Vendor}}`, `{{AuthorName}}`, …).
Claude takes the values from your existing modules or asks once.

## Defaults you may want to change

The skill is opinionated. Notable defaults:

- Claude does not commit, tag or push unless asked, and adds no AI attribution.
- New modules target Magento 2.4.6+ and PHP 8.1+, MIT licence.
- Internal working documents (specs, plans, the module's `CLAUDE.md`) are kept out of git.

Personal preferences (reply language, commit policy) are best kept in your own `CLAUDE.md`;
they take precedence over the skill.

## Contributing

The skill learns from real tasks. If Claude got something wrong while working on a module and the rule
is general (not about one module), it belongs in one of the `references/` files.
Issues and pull requests are welcome.

## License

[MIT](LICENSE)
