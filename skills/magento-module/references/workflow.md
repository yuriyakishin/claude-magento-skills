# Module workflow

## 1. Classify the task

- **Small change** (a bug in one place, a new setting, one field): read the code →
  2–5 sentences of design in chat → the user's "yes" → code + test. No spec/plan files.
- **Feature** (a new service, a new screen, a new integration in an existing module): a short design
  in chat listing the affected files and new/changed interfaces with signatures; if the feature
  changes interfaces, the DB schema or the architecture — a full spec.
- **New module or new major version**: the full cycle below.

When in doubt, choose the heavier path. If hidden complexity shows up along the way —
stop, say so, and switch to the heavier path.

## 2. Full cycle (new module / major version)

1. **Context.** Read the vendor's similar modules in `app/code/<Vendor>/*` — how config, logger,
   tests and README are done there. Do not invent a new style when a working one exists.
   Check whether the user has a **parallel project on the same topic** on another platform
   (e.g. a plugin for the same integration for another e-commerce platform) and its notes.
   Decisions about the external service (which API methods, fields and filters, data normalisation)
   have often already been made there — reuse them and do not ask the user the same question
   twice. Name any discrepancies explicitly.
2. **One question at a time.** Key decisions that usually need to be made:
   - minimum Magento/PHP version (default 2.4.6+ / PHP 8.1+);
   - storefronts: Luma, GraphQL (headless/PWA), Hyvä (separate compat package);
   - data and UI languages (English sources + the translations needed);
   - compatibility with an already installed old version (if the module is not new);
   - scope of the first version: what is mandatory, what comes in a later stage;
   - external services: local copy of the data or live requests.
3. **2–3 architecture options** with pros/cons, recommendation first.
4. **Design section by section**, with the user's confirmation after each section.
   Typical sections: overall architecture (layers, packages) → what we keep/drop/rewrite
   (for a major version) → data and DB schema → **interfaces** (purpose, methods, signatures —
   per `interface-design.md`) → core logic → storefront → admin →
   API/GraphQL → compatibility and migration → error handling → tests → stages.
5. **Spec** in `docs/specs/YYYY-MM-DD-<topic>-design.md` from the template
   `assets/scaffold/spec-template.md`. Re-read it: no "TBD", contradictions or
   ambiguities; does it fit into one plan or does it need to be split into stages.
6. **The user reads the spec** and approves or edits it.
7. **Plan** in `docs/plans/YYYY-MM-DD-<topic>-plan.md`: stages → tasks of 1–3 files each,
   each with what to do, how to verify (test/command), and the definition of done.
8. **Implementation in stages.** After each stage: tests, `php -l`, `setup:di:compile`,
   review by the `magento-reviewer` agent (or the project's own code-review agent) — then the user commits.

## 3. How to present questions and design

- Options come with understandable consequences ("stores that already installed the module will
  lose …"), not bare terms.
- Recommendation first, marked "(Recommended)", with the reason.
- Tables only where there is a real comparison; otherwise short paragraphs.
- Explain on first use every term that can be read in its everyday sense
  (e.g. "client" in MCP ≠ "customer").

## 4. The module's CLAUDE.md

Created together with the module from `assets/scaffold/CLAUDE.md.tpl`. Contains:
the module's goal, current state, links to all specs, specifics, open questions.
Update it when the module's state changes (a stage is finished, a decision is made).
It stays out of git (`*.md` in `.gitignore`).

## 5. What counts as "done"

- All module tests pass, output shown to the user.
- `bin/magento setup:di:compile` passes with no errors for the module.
- phpcs with the Magento2 standard — no errors (warnings — case by case).
- README and CHANGELOG updated if behaviour/settings changed.
- A commit message is proposed. The user commits.

If something has not been verified (e.g. it needs an admin login) — say so and
give the user instructions on what to check by hand.
