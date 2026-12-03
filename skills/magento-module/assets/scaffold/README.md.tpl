# Magento 2 {{Title}}

{{Description}}

## Features

- ...

## Requirements

- Magento Open Source / Adobe Commerce 2.4.6 or newer
- PHP 8.1 or newer

## Installation

### Composer (recommended)

```bash
composer require {{vendor}}/module-{{slug}}
bin/magento module:enable {{Vendor}}_{{Module}}
bin/magento setup:upgrade
bin/magento setup:di:compile
bin/magento cache:flush
```

### Manual

Copy the module to `app/code/{{Vendor}}/{{Module}}`, then run the same `bin/magento` commands.

## Configuration

**Stores → Configuration → ...**

| Setting | Description |
|---|---|
| ... | ... |

## How it works

...

## Troubleshooting

...

## Author

[{{AuthorName}}](https://github.com/{{GithubUser}})

## License

[MIT](LICENSE)
