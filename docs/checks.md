# Running checks

**RAN Admin Shell technical documentation** · Rockets Are Nostalgic

---

Run both the PHP and frontend quality gates before opening or updating a pull
request.

## Prerequisites

- PHP 8.0 or newer with the `hash`, `json`, and `zip` extensions
- Composer 2.2 or newer
- Git
- Node 24.21.0 and pnpm 11.13.1

## PHP checks

Install PHP dependencies and run the full aggregate gate:

```sh
composer install
composer check
```

`composer check` runs five gates in order:

- `composer check:coverage`: verifies that every maintained PHP file and the
  extensionless `bin/ran-admin-shell` CLI are directly covered by PHPStan Level
  8 and the expected PHPCS ruleset (`phpcs.xml.dist` for `resources/`,
  `phpcs-tooling.xml.dist` for `bin/`, `tools/`, `tests/`, and `fixtures/`),
  and rejects blanket, persistent (`phpcs:disable`), or legacy suppression
  directives.
- `composer lint:syntax`: checks PHP syntax across `resources/`, `tools/`,
  `tests/`, `fixtures/`, and `bin/ran-admin-shell`.
- `composer standards`: runs PHPCS across both rulesets (`RANWordPressLibrary`
  with `PHPCompatibilityWP` on shipped resources; `RAN` plus `WordPress-Extra`
  and native `PHPCompatibility` on tooling, tests, previews, and CLI). Run
  `composer standards:fix` to apply safe PHPCBF fixes across the same scopes.
- `composer analyze`: runs PHPStan at Level 8 targeting PHP 8.0 with no
  baseline or ignored errors.
- `composer test`: runs PHPUnit, including rendering, CSS cascade, menu,
  synchronization, real-binary standards controls, and the committed-`HEAD`
  package export and isolated Composer consumer distribution proof.

Commit export-affecting changes before running `composer test`: the distribution
test exports committed `HEAD` via `git archive` rather than reading uncommitted
working-tree edits.

## Frontend and release checks

Install Node dependencies with the frozen lockfile and run the frontend and
release checks:

```sh
pnpm install --frozen-lockfile
pnpm check
```

`pnpm check` runs:

- `pnpm lint:css`: runs Stylelint recursively on `resources/**/*.css` using the
  shared WordPress Stylelint baseline with narrow accommodations for BEM class
  names and `first-nested` empty lines.
- `pnpm format:check`: checks Prettier formatting on `resources/**/*.{css,js}`
  and `tests/section-navigation.test.mjs`. Run `pnpm format` to reformat files
  and `pnpm lint:css --fix` for autofixable Stylelint issues.
- `pnpm test:release`: verifies Release Please configuration, Profile A
  workflow wiring, and release-classification rules.
- `pnpm test:navigation`: tests `resources/section-navigation.js`.

## Browser preview

Start PHP's built-in server from the repository root to inspect standalone
fixtures:

```sh
php -S 127.0.0.1:18736
```

Open `/fixtures/?case=booster-sections`, `/fixtures/?case=breadcrumbs`, or
`/fixtures/notice-placement.php`, and use the **Light** and **Inverse** links
to compare both color schemes. These standalone previews do not substitute for
testing inside a real WordPress installation.

## Where next

- [RAN Admin Shell](../README.md): package overview, setup, and usage examples.
- [Compact shell v2](v2-shell.md): input contract, tokens, color schemes, and
  sticky layout rules.
- [Opt-in notice placement](notice-placement.md): full-page global and inline
  notice composition.
- [Releases](../RELEASING.md): versioning, Release Please automation, and
  consumer adoption gates.
