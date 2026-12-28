# RAN Admin Shell

**Overview** · Rockets Are Nostalgic

---

RAN Admin Shell is internal maintainer build infrastructure for Rockets Are
Nostalgic WordPress plugins, provided as-is with no SLA. It is a build-time
Composer library that synchronizes shared PHP, CSS, and optional JavaScript
resources into each plugin repository for a compact sticky admin header,
contextual navigation, notice placement, a shared footer, and an optional shared
**RAN Apps** menu.

Plugins ship the synchronized copies directly and do not depend on Composer or
this package at runtime. Only the optional shared menu coordinates across active
RAN plugins while WordPress runs.

## Example

Add `ran-admin-shell.json` to your plugin repository:

```json
{
	"schema": 1,
	"php": "includes/generated/ran-admin-shell.php",
	"css": "assets/ran-admin-shell.css",
	"provenance": "includes/generated/ran-admin-shell.provenance.json"
}
```

Synchronize the resources and verify them against your Composer lock:

```sh
vendor/bin/ran-admin-shell sync --config=ran-admin-shell.json
vendor/bin/ran-admin-shell check --config=ran-admin-shell.json --immutable
```

Enqueue the synchronized stylesheet on your admin screen, render the header
before `.wrap`, and pass your plugin's translated labels:

```php
$ran_admin_shell = array(
	'name'               => __( 'RAN Example', 'ran-example' ),
	'strapline'          => __( 'Manage settings for this site.', 'ran-example' ),
	'navigation_label'   => __( 'Plugin sections', 'ran-example' ),
	'navigation_variant' => 'thick',
	'navigation'         => array(
		array(
			'label'   => __( 'Overview', 'ran-example' ),
			'url'     => admin_url( 'admin.php?page=ran-example' ),
			'current' => true,
		),
		array(
			'label' => __( 'Settings', 'ran-example' ),
			'url'   => admin_url( 'admin.php?page=ran-example&tab=settings' ),
		),
	),
);

require EXAMPLE_PATH . 'includes/generated/ran-admin-shell.php';
```

## Requirements

- PHP 8.0 or newer with the `hash` and `json` extensions
- Composer 2.2 or newer
- WordPress 6.5 or newer on the target admin screen

## Install and update

Install RAN Admin Shell as a development dependency from its Git repository,
add `ran-admin-shell.json`, run `sync`, and commit the synchronized files and
provenance manifest:

```sh
composer config repositories.ran-admin-shell vcs https://github.com/RocketsAreNostalgic/ran-admin-shell.git
composer require --dev ran/admin-shell
vendor/bin/ran-admin-shell sync --config=ran-admin-shell.json
```

Verify in CI that committed copies match the locked package revision:

```sh
vendor/bin/ran-admin-shell check --config=ran-admin-shell.json --immutable
```

To update, run `composer update ran/admin-shell`, run `sync` again, and commit
the updated copies and provenance file. If your plugin sets
`navigation_variant` and wants cross-document page transitions, add
`"transitions"` to `ran-admin-shell.json` and enqueue the synchronized
stylesheet; see
[Peer navigation and cross-document transitions](docs/v2-shell.md#peer-navigation-and-cross-document-transitions).
Keep `vendor/` and this package out of installable WordPress plugin archives.

## Usage

### Admin header

Only a non-empty `name` is required. `home_url`, `strapline`, `logo`,
`background`, `version`, `color_scheme`, `actions`, `action_class`,
`navigation`, `navigation_variant`, `navigation_label`, `breadcrumbs`, and
`breadcrumbs_label` are optional. Blank or invalid optional values emit no
markup and reserve no layout space.

- **Labels and translation:** Synchronized templates cannot carry a plugin text
  domain. Always pass translated `navigation_label` and `breadcrumbs_label`
  values from your plugin's text domain; if omitted, the shell falls back to
  `"Plugin sections"` and `"Breadcrumbs"` in English so navigation landmarks
  remain labeled.
- **Actions:** Items in `actions` default to WordPress's `.button` class. Pass
  `action_class` on `$ran_admin_shell` or `class` on an individual action to
  substitute your own button classes (for example, `@wordpress/ui` classes)
  without unlayered `.button` overrides.
- **Layout and notices:** Render the shell before your plugin's `.wrap`, keep
  ancestors free of scrolling or clipping overflow that breaks sticky layout,
  and keep `#screen-meta-links` stacked above the shell. See
  [Compact shell v2](docs/v2-shell.md) for the complete input, token, color
  scheme, and cross-document view-transition opt-in contract, and
  [Opt-in notice placement](docs/notice-placement.md) for the native global
  notice destination.

### Optional section navigation script

Add `"section_navigation": "assets/section-navigation.js"` to
`ran-admin-shell.json` to export the optional ES module. It exports
`createSectionNavigation(host)` for an opted-in `.ran-section-navigation` track
with `update({ animate, afterPaint })`, `snapshot()`, `transfer(previous)`, and
`destroy()`. Consumers keep native links and authoritative current-page state;
the controller animates only the decorative indicator.

### Optional view-transitions stylesheet

Add `"transitions": "assets/ran-admin-shell-transitions.css"` to
`ran-admin-shell.json`, run `sync`, and enqueue the synchronized stylesheet
conditionally after the main shell stylesheet on the section-navigation screens
that use `navigation_variant` without breadcrumbs (both the departing and
arriving pages must load it; skip it on breadcrumb sub-pages and unrelated
admin screens):

```php
add_action( 'admin_enqueue_scripts', static function ( string $hook_suffix ): void {
	if ( ! str_ends_with( $hook_suffix, '_page_ran-example' ) ) {
		return;
	}

	wp_enqueue_style(
		'ran-example-admin-shell-transitions',
		plugins_url( 'assets/ran-admin-shell-transitions.css', EXAMPLE_FILE ),
		array( 'ran-example-admin-shell' ),
		EXAMPLE_VERSION
	);
} );
```

This opts those screens into reduced-motion-guarded cross-document indicator
transitions while keeping transitions off unrelated admin pages.

### Optional shared footer

Add `"footer": "includes/generated/ran-admin-shell-footer.php"` to
`ran-admin-shell.json` and include it at the end of `.wrap` (its styles live in
`admin-shell.css`):

```php
$ran_admin_shell_footer = array(
	'name'    => 'Example for Forms',
	'version' => EXAMPLE_VERSION,
);
include EXAMPLE_PATH . 'includes/generated/ran-admin-shell-footer.php';
```

Pass the plugin's short name without the `RAN` prefix because the Rockets Are
Nostalgic wordmark sits on the same line. Only `name` is required. The footer
uses a `<div>`, leaving WordPress's own `contentinfo` landmark intact.

### Optional shared menu

Add `"menu": "includes/generated/ran-admin-shell-menu.php"` to
`ran-admin-shell.json` and include it from an `admin_menu` callback at the
default priority instead of calling `add_options_page()`:

```php
add_action( 'admin_menu', static function (): void {
	$ran_admin_shell_menu_page = array(
		'slug'        => 'ran-example',
		'title'       => __( 'RAN Example for Forms', 'ran-example' ),
		'short_title' => __( 'Example', 'ran-example' ),
		'capability'  => 'manage_options',
		'callback'    => 'ran_example_render_page',
		'parent'      => 'options-general.php',
		'menu_title'  => __( 'RAN Apps', 'ran-example' ),
	);
	include EXAMPLE_PATH . 'includes/generated/ran-admin-shell-menu.php';
} );
```

The first six keys (`slug`, `title`, `short_title`, `capability`, `callback`,
and `parent`) are required; `menu_title` is optional. When grouped, the shared
top-level menu uses the first non-default `menu_title` across grouped pages
(sorted by `slug`) so translations take precedence, or falls back to
**RAN Apps**.

When a user can open one RAN page, it stays under `parent`; when they can open
two or more, they group under **RAN Apps**. Link to the page with
`admin_url( 'admin.php?page=ran-example' )` and match the screen hook with
`str_ends_with( $hook_suffix, '_page_ran-example' )` because the prefix changes
with the translated menu name. When multiple plugins ship different copies, the
highest copy number builds the menu for all of them.

## Limits

- Internal maintainer build infrastructure provided as-is with no SLA.
- Build-time only: this package is not an activatable WordPress plugin, defines
  no Composer autoloading, enqueues no assets automatically, and ships no React
  or `@wordpress/ui` runtime bundle.
- Does not replace WordPress contextual Help or Screen Options, and ships no
  shared auxiliary drawers.
- Does not emit `<style>` elements inside `<body>`; cross-document
  `@view-transition` animations require the consumer to sync and enqueue the
  optional `"transitions"` stylesheet during `admin_enqueue_scripts`.
- Synchronized files carry no plugin text domain; consumers supply translated
  labels.

## Where next

- [Compact shell v2](docs/v2-shell.md): input contract, action classes, color
  schemes, design tokens, view-transition opt-in, and sticky layout.
- [Opt-in notice placement](docs/notice-placement.md): full-page global and
  inline notice composition.
- [Native contextual Help](docs/native-help.md): screen help tabs, Screen
  Options, and header stacking rules.
- [Auxiliary drawers](docs/auxiliary-drawers.md): current zero-drawer scope and
  extension requirements.
- [Running checks](docs/checks.md): local PHP, CSS, release, distribution, and
  preview verification commands.
- [Releases](RELEASING.md): Conventional Commits, Release Please automation,
  and consumer adoption gates.
- [Support](https://github.com/RocketsAreNostalgic/.github/blob/main/SUPPORT.md):
  how to ask questions and report bugs.
- [Contributing](https://github.com/RocketsAreNostalgic/.github/blob/main/CONTRIBUTING.md):
  how to propose changes and follow review rules.
- [Security](https://github.com/RocketsAreNostalgic/.github/blob/main/SECURITY.md):
  how to report security vulnerabilities confidentially.

## License

Licensed under [GPL-2.0-or-later](LICENSE), including the images. Rockets Are
Nostalgic™ and our logos are our trademarks, and the license doesn't give
permission to use them as your own brand.

WordPress is a trademark of the WordPress Foundation; RAN Admin Shell is
independent and isn't affiliated with or endorsed by WordPress.
