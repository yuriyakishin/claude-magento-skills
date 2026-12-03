{
    "name": "{{vendor}}/module-{{slug}}",
    "description": "{{Description}}",
    "type": "magento2-module",
    "keywords": [
        "magento",
        "magento2",
        "magento2-module"
    ],
    "authors": [
        {
            "name": "{{AuthorName}}",
            "email": "{{AuthorEmail}}",
            "homepage": "https://github.com/{{GithubUser}}"
        }
    ],
    "support": {
        "issues": "https://github.com/{{GithubUser}}/magento2-{{slug}}/issues",
        "source": "https://github.com/{{GithubUser}}/magento2-{{slug}}"
    },
    "require": {
        "php": ">=8.1",
        "magento/framework": ">=103.0.6"
    },
    "license": [
        "MIT"
    ],
    "autoload": {
        "files": [
            "registration.php"
        ],
        "psr-4": {
            "{{Vendor}}\\{{Module}}\\": ""
        }
    }
}
