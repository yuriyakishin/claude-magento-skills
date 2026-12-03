# {{Vendor}}_{{Module}} — <topic>

Date: YYYY-MM-DD. Status: draft | approved by the user.

## Why

The problem and the goal in plain words. Who the module/feature is for.

## Decisions

| Question | Decision | Why |
|---|---|---|
| Minimum versions | Magento 2.4.6+ / PHP 8.1+ | ... |
| ... | ... | ... |

## Architecture

Packages, layers, who depends on whom. Table "layer → what it does → depends on".

## What we take from the old version (major version only)

| Part | Decision (keep / rewrite / drop / new) | Reason | What happens to users' data |
|---|---|---|---|

## Data

Tables, columns, indexes, what is copied to the order, migration.

## Interfaces

Map: interface → purpose → caller → implementation → `@api` yes/no.
For each — full method signatures and behaviour: empty result or exception.
Agreed before the code (see the skill's `interface-design.md`).

## Logic

Main services and their behaviour, including errors and external service outages.

## Storefront

Luma / GraphQL / Hyvä: what the customer sees, scenarios.

## Admin

Settings (`section/group/field` paths), screens, ACL.

## API

REST/GraphQL: requests, responses, access.

## Compatibility and migration

What stays, what changes, how existing installs are upgraded.

## Testing

What unit tests cover, what is verified live and by whom.

## Stages

1. ... — can be released separately? yes/no
2. ...

## Out of scope

What we deliberately do not do in this version.
