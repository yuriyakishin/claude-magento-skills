---
name: magento-learn
description: Turns a mistake made during Magento 2 module work into a lasting rule, so the same class of mistake is caught earlier next time. Use when the user says "remember this", "learn from this", "add this to the skill", "this should be a rule", or calls /magento-learn after Claude got something wrong in a module (a bug it introduced, a review finding, a wrong assumption about Magento core, a rule it broke). Proposes the exact text and where it goes; writes nothing without the user's approval.
---

# Learn from a mistake

The goal is not to fix the bug — that is done already or is done separately. The goal is to
make sure **the same class of mistake** does not happen again: in this module, in the user's
other modules, or for anyone who uses the magento-module skill.

## 1. Understand what went wrong

Collect, from the conversation and the code:

- **Symptom** — what was observed (error text, wrong behaviour, a review finding).
- **Cause** — the real reason, checked in the code or in Magento core, not guessed.
- **Why it was not caught** — which rule was missing, unclear, or present but not followed.

If the cause is not verified yet, verify it first (read the core class, run the test).
A rule built on a wrong cause is worse than no rule.

## 2. Decide where the lesson belongs

| The lesson is about… | It goes to |
|---|---|
| Magento itself — true on any Magento 2.4.x install | the magento-module skill: `references/gotchas.md` (a trap with symptom/cause/right way), `code-rules.md` (a rule), `security.md` (an attack class), `testing-release.md` (a check), `workflow.md` (a process step) |
| One module — its design, an external API's quirk, a decision | that module's `CLAUDE.md` or its spec in `docs/specs/` |
| The user's personal preference (language, commit policy, style beyond the skill) | the user's own `CLAUDE.md` (project or `~/.claude/CLAUDE.md`) |
| Something a reviewer should catch | also the checklist in the `magento-reviewer` agent |
| A dangerous pattern that can be spotted by text | also a rule in the plugin's `hooks/check-patterns.php` |

Generality test for the skill: "would this rule be true and useful on someone else's
Magento 2.4.6 install, for a module that has nothing to do with this one?" If not, it does
not go into the skill. Never put store-specific names, attribute codes, hosts or versions
into the skill.

## 3. Find the editable copy of the skill

An installed plugin lives in a cache that is overwritten on update — never edit it there.

1. Look for a local clone: resolve `~/.claude/skills/magento-module` if it is a symlink, or ask
   the user once where their clone of the skills repository is.
2. If there is no clone, prepare the proposal as a GitHub issue / pull request text for the
   skills repository and give it to the user.

## 4. Check before proposing

- Read the target file. If the rule already exists, the problem is that it was missed or is
  unclear: propose a sharper wording or a better place (e.g. move it into the SKILL.md
  "Do not start without" list), not a duplicate.
- If an existing rule is wrong, propose correcting it, and say which earlier advice was wrong.
- Keep the style of the target file: `gotchas.md` entries are **bold title** / Symptom /
  Cause / Right way; rules are one or two lines with the reason.

## 5. Propose, one change at a time

For each change show:

```
Target:   <file> → <section>
Why:      <symptom → cause, one or two lines>
Text:     <the exact text to insert, in final form>
```

Ask for approval of each change separately; recommend first, explain the consequence of
skipping it. Apply only what the user approves. Do not commit — prepare a one-line English
commit message for the user.

## Rules

- One lesson → the smallest rule that would have prevented it. No essays, no history of the bug.
- Rules in the skill are written in English, as the rest of the skill.
- Do not weaken or delete rules unless the user asks or the rule is proven wrong.
- If the mistake was a one-off slip and an existing rule already covers it clearly, say so —
  not every mistake needs a new rule.
