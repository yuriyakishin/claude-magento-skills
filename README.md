# Magento 2 Skills for Claude Code

A [Claude Code](https://claude.com/claude-code) plugin with skills for developing Magento 2 modules.

## What's inside

| Part | What it does |
|---|---|
| `magento-module` skill | Triggers when a task touches Magento 2 module code: creating a new module, adding a feature, auditing/refactoring an old module, designing service contracts, tests, security review, preparing a release |
| `magento-learn` skill | After Claude gets something wrong in a module, turns the mistake into a rule in the right place — the skill, the module's `CLAUDE.md` or your own — with your approval for each change |
| `magento-reviewer` agent | Read-only code review of a module or a diff: correctness, security attack scenarios, Magento architecture and the skill's standard. Reports findings with `file:line`, never edits |
| Pattern-check hook | After Claude writes to a `.php`/`.phtml` file, scans the new text for risky patterns (ObjectManager, `unserialize`, superglobals, SQL concatenation, unescaped template output, inline scripts, …) and reminds Claude. Never blocks an edit |

The `magento-module` skill gives Claude a shared standard for Magento 2 module work: a workflow
(spec → approval → plan → code → verification), code rules, a list of real Magento traps
with symptoms and fixes, a security checklist, and templates for a new module.

```
.claude-plugin/                 # plugin and marketplace manifests
agents/
└── magento-reviewer.md         # read-only review agent
hooks/
├── hooks.json                  # PostToolUse hook registration
└── check-patterns.php          # pattern rules and reminders (needs php on PATH)
skills/
├── magento-learn/SKILL.md      # turn a mistake into a rule
└── magento-module/
    ├── SKILL.md                # entry point: scenarios and core rules
    ├── references/
    │   ├── workflow.md         # workflow: spec → plan → code → verification
    │   ├── code-rules.md       # code rules (PHP, Magento, storefront, DB, composer)
    │   ├── gotchas.md          # known Magento traps with symptoms
    │   ├── interface-design.md # designing Api/ interfaces: purpose, methods, signatures
    │   ├── audit-refactor.md   # auditing an old module and upgrading without breaking installs
    │   ├── security.md         # security checklist: accounts, tokens, endpoints, data
    │   └── testing-release.md  # tests, verification, release checklist
    └── assets/scaffold/        # templates for a new module (composer.json, module.xml, README, ...)
```

## Installation

### As a plugin (recommended)

In Claude Code:

```
/plugin marketplace add yuriyakishin/claude-magento-skills
/plugin install magento-skills@magento-skills
```

### As a personal skill

This gives you the skills only — the agent and the hook work only when installed as a plugin.

```bash
git clone https://github.com/yuriyakishin/claude-magento-skills.git ~/claude-magento-skills
ln -s ~/claude-magento-skills/skills/magento-module ~/.claude/skills/magento-module
```

Use one of the two options, not both — otherwise the skill is listed twice.

### Trying out local changes

To test a clone of this repository as a plugin without installing it:

```bash
claude --plugin-dir /path/to/claude-magento-skills
```

## Usage

The skill triggers on its own when a task touches Magento 2 module code: "create a module that…",
"review app/code/Acme/Shipping", "prepare the 2.0.0 release", or opening a file under `app/code`.
You can also call it explicitly with `/magento-module`.

Ask for a review in plain words ("review the module", "check my changes before I commit") or
name the agent: "use magento-reviewer on app/code/Acme/Shipping".

When Claude made a mistake worth remembering, say "learn from this" or call `/magento-learn`.
Claude proposes where the rule belongs and its exact text; nothing is written without your "yes".

The scaffold templates use placeholders for the vendor and author (`{{Vendor}}`, `{{AuthorName}}`, …).
Claude takes the values from your existing modules or asks once.

## Defaults you may want to change

The skill is opinionated. Notable defaults:

- Claude does not commit, tag or push unless asked, and adds no AI attribution.
- New modules target Magento 2.4.6+ and PHP 8.1+, MIT licence.
- Internal working documents (specs, plans, the module's `CLAUDE.md`) are kept out of git.

Personal preferences (reply language, commit policy) are best kept in your own `CLAUDE.md`;
they take precedence over the skill.

## Recommended project settings

Prompts tell Claude what not to do; permission rules make it impossible. Add this to your
Magento project's `.claude/settings.json` (or merge it with what is there):

```json
{
  "permissions": {
    "deny": [
      "Read(**/app/etc/env.php)",
      "Edit(**/app/etc/env.php)",
      "Bash(git push --force*)",
      "Bash(git push -f*)",
      "Bash(git reset --hard*)",
      "Bash(bin/magento admin:user:create*)",
      "Bash(php bin/magento admin:user:create*)",
      "Bash(bin/magento setup:uninstall*)",
      "Bash(php bin/magento setup:uninstall*)"
    ],
    "ask": [
      "Bash(git commit*)",
      "Bash(git tag*)",
      "Bash(git push*)"
    ]
  }
}
```

- `app/etc/env.php` holds the database password and the encryption key (`crypt/key`) — Claude
  has no reason to read it. Ask it to use `bin/magento config:show` for the values it needs.
- Force-push and hard reset destroy work; admin users and uninstall change the installation
  in ways that should stay a human decision.
- `ask` matches the skill's rule "commit, tag and push only when asked": Claude prepares the
  command, you confirm it.

Rules match the start of a command, so they are a guard rail, not a sandbox: for example,
`Read` rules do not stop `cat app/etc/env.php` in a shell. For a hard boundary, run Claude
Code with its sandbox enabled.

## Contributing

The skill learns from real tasks. If Claude got something wrong while working on a module and the rule
is general (not about one module), it belongs in one of the `references/` files — `/magento-learn`
helps find the right place and wording. A dangerous pattern that can be spotted by text can also
become a rule in `hooks/check-patterns.php`.
Issues and pull requests are welcome.

## License

[MIT](LICENSE)
