# TrafficFlow Dev Toolbox

[![Test](https://github.com/trafficflowhq/trafficflow-dev-toolbox/actions/workflows/toolbox-test.yml/badge.svg?branch=trunk)](https://github.com/trafficflowhq/trafficflow-dev-toolbox/actions/workflows/toolbox-test.yml?query=branch%3Atrunk)
[![Lint](https://github.com/trafficflowhq/trafficflow-dev-toolbox/actions/workflows/toolbox-lint.yml/badge.svg?branch=trunk)](https://github.com/trafficflowhq/trafficflow-dev-toolbox/actions/workflows/toolbox-lint.yml?query=branch%3Atrunk)

Shared lint rules, test setup and GitHub workflows for TrafficFlow WordPress plugins. Every plugin repo uses this toolbox, so all plugins are checked the same way and no repo keeps its own copy of the rules.

Licence: GPL-2.0-or-later. See [LICENSE](LICENSE).

## What is inside

| Part | Where | Used by the plugin as |
| --- | --- | --- |
| PHPCS standard `TrafficFlow` (WordPress-Extra, WordPress-Docs, PHP 7.4+ compatibility) | [TrafficFlow/ruleset.xml](TrafficFlow/ruleset.xml) | `<rule ref="TrafficFlow"/>` in `phpcs.xml.dist` |
| PHPStan base (level 5, WordPress extension) | [phpstan/base.neon](phpstan/base.neon) | `includes:` in `phpstan.neon.dist` |
| Pest, without WordPress | [src/bootstrap-unit.php](src/bootstrap-unit.php) | `require` in `tests/bootstrap.php`; the plugin stubs the WordPress functions it calls in `tests/wp-stubs.php` |
| ESLint, Prettier, Stylelint (WordPress configs) | [eslint.config.mjs](eslint.config.mjs), [prettier.config.cjs](prettier.config.cjs), [stylelint.config.cjs](stylelint.config.cjs) | one-line config files that re-export these |
| Workflows: lint, test, release, shared plugins | [.github/workflows/](.github/workflows/) | `uses: trafficflowhq/trafficflow-dev-toolbox/.github/workflows/<name>.yml@2.2.0` |

Composer installs all PHP tools and pnpm installs all JavaScript tools: a plugin lists only the toolbox as its dev dependency.

[tests/fixture-plugin/](tests/fixture-plugin/) is a complete example plugin. CI runs every workflow on it, so it always shows a setup that works. Copy its files when you add the toolbox to a plugin.

## Add the toolbox to a plugin

1. Add the toolbox to `composer.json`:

    ```json
    {
        "repositories": [
            { "type": "vcs", "url": "https://github.com/trafficflowhq/trafficflow-dev-toolbox" }
        ],
        "require-dev": {
            "trafficflowhq/trafficflow-dev-toolbox": "2.2.0"
        },
        "config": {
            "allow-plugins": {
                "dealerdirect/phpcodesniffer-composer-installer": true,
                "pestphp/pest-plugin": true,
                "phpstan/extension-installer": true
            },
            "platform": {
                "php": "8.3"
            }
        },
        "scripts": {
            "lint:php": "phpcs",
            "phpcbf": "phpcbf",
            "phpstan": "phpstan analyse --memory-limit=1G",
            "test:php": "pest"
        }
    }
    ```

2. Add it to `package.json`, if the plugin has JavaScript or CSS:

    ```bash
    pnpm add -D github:trafficflowhq/trafficflow-dev-toolbox#2.2.0
    ```

    Then add the scripts `lint:js` (`eslint .`), `lint:css` (`stylelint "assets/**/*.css"`) and `test:js` (`vitest run`), as in the fixture plugin.

    `platform` keeps the lock file on PHP 8.3, the version CI and the self-hosted runner use, even when your own computer runs a newer PHP.

3. Copy these files from [tests/fixture-plugin/](tests/fixture-plugin/) and change the plugin name, text domain and prefix: `phpcs.xml.dist`, `phpstan.neon.dist`, `phpunit.xml.dist`, `tests/bootstrap.php`, `tests/wp-stubs.php`, `eslint.config.mjs`, `stylelint.config.cjs`, `prettier.config.cjs`, `.distignore`.

4. Add one workflow per purpose, named as in Lenn & Lucy: workflows `Lint`, `Test`, `Build` and `Release`, jobs «area + what (tool)», test jobs «language + layer (tool, target)», no configuration details in names. [trafficflow-redirects](https://github.com/trafficflowhq/trafficflow-redirects/tree/trunk/.github/workflows) shows the full set. `.github/workflows/lint.yml`:

    ```yaml
    name: Lint
    on:
      pull_request:
      push:
        branches: [trunk]
      workflow_dispatch:
    concurrency:
      group: lint-${{ github.ref }}
      cancel-in-progress: ${{ github.ref != 'refs/heads/trunk' }}
    permissions:
      contents: read
    jobs:
      checks:
        name: Code checks (PHPCS, PHPStan, ESLint)
        uses: trafficflowhq/trafficflow-dev-toolbox/.github/workflows/lint.yml@2.2.0
    ```

    `test.yml` has the same header with `name: Test` and the job `unit` named `Unit tests (Pest)` that uses `test.yml`. `build.yml` has `name: Build` and the job `zip` named `Plugin zip (Dev Toolbox)` that uses `release.yml` with `dry-run: true`. It builds the zip on every PR, so a missing header line, a wrong `.distignore` or a failing asset or Composer build shows up before the release, and keeps no copy: artifacts of private repos count against the organization's storage quota.

5. Add `.github/workflows/release.yml`:

    ```yaml
    name: Release
    on:
      push:
        tags: ['[0-9]+.[0-9]+.[0-9]+']
    jobs:
      release:
        name: GitHub release (Dev Toolbox)
        uses: trafficflowhq/trafficflow-dev-toolbox/.github/workflows/release.yml@2.2.0
        permissions:
          contents: write
        with:
          slug: trafficflow-dynamic-pricing-addon
          main-file: trafficflow-dynamic-pricing-addon.php
    ```

## Rules for every plugin

- Repo, folder, main file, text domain and zip share one name with the prefix `trafficflow-`, like every TrafficFlow repo, for example `trafficflow-redirects`. The title in the header starts with «TrafficFlow», for example «TrafficFlow Redirects». A plain name such as `redirects` can clash with a plugin on wordpress.org.
- The header has `License: GPL-2.0-or-later` and `Update URI: false`. The release workflow fails without the licence line.
- The version in the header and the tag match: `Version: 1.3.0` is released with the tag `1.3.0`, never `v1.3.0`.
- `.distignore` lists everything that does not belong in the zip: tests, configs, `vendor/` (unless the plugin needs runtime Composer packages), `node_modules/`.
- A private plugin runs its jobs on the self-hosted runner, because GitHub bills the minutes of private repos. Lint, test, build and release go to the small `pve0-light` slots, which have PHP 8.3 and Composer but no sudo for `setup-php` and no `gh`; the release step uses `softprops/action-gh-release` instead:

    ```yaml
    with:
      runs-on: '["self-hosted","linux","pve0-light"]'
      setup-php: false
    ```

    Jobs of the plugin's own that start wp-env use `'["self-hosted","linux","pve0"]'` and check PHP with `php -v` instead of `setup-php`.

    Public repos stay on `ubuntu-latest`: a pull request from a fork must never run on our own machine.

## Check the shared plugins in a shop

A shop never edits a shared plugin: it unpacks the release zip into its `trafficflow-<name>/` folder and commits it unchanged. The workflow `shared-plugins.yml` checks that. It finds every `trafficflow-*` folder in `wp-content/mu-plugins/` and `wp-content/plugins/`, reads the `Version:` line of the folder's main file, downloads the zip of that release and compares every file. A changed, added or missing file fails the check, with one annotation per file. The job summary lists each folder with its version.

Add `.github/workflows/shared-plugins.yml` to the shop:

```yaml
name: Shared plugins
on:
  pull_request:
    paths:
      - 'wp-content/mu-plugins/trafficflow-*/**'
      - 'wp-content/plugins/trafficflow-*/**'
      - '.github/workflows/shared-plugins.yml'
  push:
    branches: [main]
    paths:
      - 'wp-content/mu-plugins/trafficflow-*/**'
      - 'wp-content/plugins/trafficflow-*/**'
      - '.github/workflows/shared-plugins.yml'
  workflow_dispatch:
permissions:
  contents: read
jobs:
  check:
    name: Shared plugins (Dev Toolbox)
    uses: trafficflowhq/trafficflow-dev-toolbox/.github/workflows/shared-plugins.yml@2.2.0
    with:
      runs-on: '["self-hosted","linux","pve0-light"]'
      app-id: ${{ vars.TRAFFICFLOW_RELEASES_APP_ID }}
      exclude: trafficflow-onepagecheckout trafficflow-onepagecheckout-pro
    secrets:
      app-private-key: ${{ secrets.TRAFFICFLOW_RELEASES_PRIVATE_KEY }}
```

- Use the shop's default branch under `push`.
- `exclude` lists `trafficflow-*` folders that are not releases of a plugin repo under `trafficflowhq`, such as OnePageCheckout. Leave it out when there are none.
- Private plugins need the GitHub App `trafficflow-releases` (repository permission `Contents: Read-only` on the plugin repos). Set its ID as the repository variable `TRAFFICFLOW_RELEASES_APP_ID` and its private key as the repository secret `TRAFFICFLOW_RELEASES_PRIVATE_KEY` in each shop: on GitHub's Free plan, private repos cannot use organization secrets. A shop that uses only public plugins leaves out `app-id` and `secrets`.
- The check needs `curl`, `jq` and `unzip` on the runner, as on `pve0-light` and `ubuntu-latest`.

## Write unit tests

Unit tests run without WordPress. Each plugin defines the WordPress functions its code calls as plain functions in `tests/wp-stubs.php`, the same way kingnature and Lenn & Lucy do. A test that needs a different value sets it in `$GLOBALS` and the stub reads it there; reset those globals in `afterEach`. Keep the stubs minimal: what needs real WordPress belongs in an integration test.

## Run the checks locally

```bash
composer lint:php
```

```bash
composer phpstan
```

```bash
composer test:php
```

```bash
pnpm lint:js
```

```bash
pnpm lint:css
```

```bash
pnpm test:js
```

## Change the toolbox

Every change goes through a PR here; CI runs the lint, test and release workflows on the fixture plugin and installs the toolbox from GitHub the way a plugin does. It runs the shared plugins workflow on [tests/shared-plugins/](tests/shared-plugins/), a site with the unpacked Mail Log 1.0.0 release, and [tests/shared-plugins-cases.sh](tests/shared-plugins-cases.sh) runs the same check on copies with a changed, added or missing file, an unknown version and a folder that is not a release. A release is a tag with the bare full version, without a `v`: `1.0.2` for a fix, `1.1.0` for a new rule or option, `2.0.0` when plugins must change their setup. Plugins always pin the full version, in `composer.json`, `package.json` and the workflow `uses:` lines, and move to a new release in their own PR.

A new lint rule can make the checks of every plugin fail. Before such a release, run the new rule on each plugin and fix its findings there first.
