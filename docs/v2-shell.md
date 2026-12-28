# Compact shell v2

**RAN Admin Shell technical documentation** · Rockets Are Nostalgic

---

The v2 shell uses native PHP markup and public WordPress Design System tokens.
It ships two required runtime resources (PHP and CSS) and four optional ones:
section navigation, view transitions, a footer, and a shared menu. There is no
React bundle, automatic asset enqueue, or runtime cross-plugin dependency other
than the optional shared menu. Consumer pages can use WordPress UI alongside
the shell without replacing destination links with tab widgets.

## Identity and navigation

Only `name` is required. The shell wraps its markup in a
`<div class="ran-admin-shell">` rather than a `<header>` so WordPress's main
landmark does not report a misplaced banner. The optional `strapline` supplies
the publisher line; `logo`, `version`, `actions`, and decorative `background`
remain independent. When `home_url` supplies a usable destination, one native
link wraps the identity heading, optional logo, and strapline while non-link
version metadata stays outside the link. Actions and section links remain
separate. An absent or blocked URL leaves plain text.

```php
$ran_admin_shell = array(
	'name'             => __( 'RAN Example', 'ran-example' ),
	'strapline'        => __( 'Rockets Are Nostalgic', 'ran-example' ),
	'navigation_label' => __( 'Plugin sections', 'ran-example' ),
	'navigation'       => array(
		array(
			'label'   => __( 'Overview', 'ran-example' ),
			'url'     => $overview_url,
			'current' => true,
		),
		array(
			'label' => __( 'Settings', 'ran-example' ),
			'url'   => $settings_url,
		),
	),
);
```

### Actions

Each valid entry in `actions` requires non-empty scalar `label` and `url`
values (validated with `esc_url()`). By default, action links emit
`class="button"` and receive the shell's `.ran-admin-shell__actions > a.button`
styles.

Consumers using `@wordpress/ui` or another layered button system can avoid
WordPress's unlayered `.button` styles by supplying custom space-separated CSS
classes:

- Set `action_class` on `$ran_admin_shell` to replace `.button` for every
  action in the header.
- Set `class` on an individual action item to override `action_class` (or the
  default `.button`) for that item.

Only ASCII class tokens matching `[A-Za-z0-9_-]+` are retained, deduplicated,
and escaped with `esc_attr()`. Blank, non-scalar, or invalid values fall back
to `action_class` and then to `button`.

Replacing `button` also drops the shell's inverse, hover, and `forced-colors`
action rules (only the shell's generic focus outline remains). Your custom
classes must supply colors, hover, and `forced-colors` styles with at least
4.5:1 text contrast in both `light` and `inverse` color schemes.

### Peer navigation and cross-document transitions

Use `navigation` for peer page destinations. The selected link is underlined
and has `aria-current="page"`; links retain their URLs and ordinary browser
navigation. These are not ARIA tabs.

An optional `navigation_variant` of exactly `thick` or `thin` opts peer
navigation into the shared static section-navigation styling. Absent or invalid
values preserve the default markup and styling; valid breadcrumbs take
precedence. For standalone navigation, consumers can apply
`ran-section-navigation` and `ran-section-navigation--thick` or
`ran-section-navigation--thin` to a labeled `<nav>`, and
`ran-section-navigation__link` to its destination anchors. Set
`aria-current="page"` on at most one link. Both profiles use a 2px current
border: the inherited shell indicator token, otherwise the WordPress admin
theme color (`--wp-admin-theme-color`, falling back to `#3858e9`).

On pointer devices (`@media (hover: hover)`), hovering an inactive destination
colors its pre-reserved 2px `border-block-end` using
`--ran-admin-shell-nav-hover-indicator` (`#767676` in light mode, `#73849e` in
inverse) or `--ran-section-indicator-hover-color` (inheriting
`--ran-admin-shell-nav-hover-indicator`, otherwise `#767676`). The hover
underline stays visually subtler than the active indicator while maintaining at
least 3:1 contrast even over the darkest 0.08-opacity background-image
composite or classic `#f0f0f1` admin background, causes no layout shift, never
moves or corrupts the sliding active indicator, and leaves touch devices,
`aria-current="page"`, keyboard focus, and `forced-colors` (`CanvasText`
active, `Canvas` inactive, `Highlight` hover and focus) intact. Consumers own
labels, permissions, URLs, and authoritative current state. Static styles need
no script; the optional controller supplies shared motion and focus scrolling.

The shell template never emits `<style>` elements inside `<body>`. The
stylesheet registers `view-transition-name: ran-section-header-indicator` on
the opted-in indicator under `@media (prefers-reduced-motion: no-preference)`,
which stays inert until the document opts into cross-document view transitions.
To enable cross-document transitions on section-navigation screens without
breadcrumbs, add the optional `"transitions"` output to `ran-admin-shell.json`,
run `sync`, and enqueue the synchronized stylesheet after the main shell
stylesheet during `admin_enqueue_scripts`:

```json
{
	"schema": 1,
	"php": "includes/generated/ran-admin-shell.php",
	"css": "assets/ran-admin-shell.css",
	"transitions": "assets/ran-admin-shell-transitions.css",
	"provenance": "includes/generated/ran-admin-shell.provenance.json"
}
```

```php
add_action( 'admin_enqueue_scripts', static function ( string $hook_suffix ): void {
	if ( ! str_ends_with( $hook_suffix, '_page_ran-example' ) ) {
		return;
	}

	wp_enqueue_style(
		'ran-example-admin-shell',
		plugins_url( 'assets/ran-admin-shell.css', EXAMPLE_FILE ),
		array(),
		EXAMPLE_VERSION
	);
	wp_enqueue_style(
		'ran-example-admin-shell-transitions',
		plugins_url( 'assets/ran-admin-shell-transitions.css', EXAMPLE_FILE ),
		array( 'ran-example-admin-shell' ),
		EXAMPLE_VERSION
	);
} );
```

Always guard the enqueue to the exact section-navigation screens without
breadcrumbs (both the page being left and the page being opened must load the
stylesheet for a cross-document transition to run). Leaving it unenqueued on
breadcrumb sub-pages and other admin screens keeps transitions scoped to the
intended peer-navigation views.

### Breadcrumbs and navigation labels

For a hierarchical page, provide `breadcrumbs` instead:

```php
$ran_admin_shell['breadcrumbs_label'] = __( 'Breadcrumbs', 'ran-example' );
$ran_admin_shell['breadcrumbs']       = array(
	array(
		'label' => __( 'Overview', 'ran-example' ),
		'url'   => $overview_url,
	),
	array(
		'label' => __( 'Settings', 'ran-example' ),
		'url'   => $settings_url,
	),
	array(
		'label' => __( 'Secure credential storage', 'ran-example' ),
	),
);
```

Every item needs a nonblank scalar label. Every ancestor needs a nonblank
scalar URL that remains nonempty after WordPress `esc_url()` escaping. The
final item is the current location, rendered as text with `aria-current="page"`;
its URL and any `current` flags are ignored. Invalid members intentionally
invalidate the whole trail rather than rendering a partial hierarchy. A valid
trail takes precedence over peer navigation. Empty or invalid breadcrumbs fall
back to valid `navigation`; without either, the navigation region is absent.

Because synchronized templates cannot carry a plugin text domain, always pass
translated `navigation_label` and `breadcrumbs_label` strings from your
plugin's text domain. When omitted or blank, the shell falls back to
`"Plugin sections"` and `"Breadcrumbs"` in English so the `<nav>` landmark is
never unlabeled.

### URL validation

All optional URL inputs (`home_url`, `logo`, `background`, `navigation`,
`actions`, and ancestor `breadcrumbs`) are validated and rendered with
WordPress `esc_url( trim( (string) ... ) )`. Supply absolute `https://` URLs,
root-relative `/...` paths, `#fragment` links, or `admin.php?...` / `?query`
URLs with any `:` inside query values percent-encoded (`%3A`). Real WordPress
`esc_url()` returns `''` for `?query` or `admin.php?...` URLs containing an
unencoded `:` when no literal `/?` appears before the first colon (WordPress
core's protocol filter otherwise treats the prefix before `:` as a disallowed
protocol, so optional items fail closed and breadcrumbs fall back), and
prefixes dot-relative `./...` paths with `http://`.

## Color schemes

`color_scheme` accepts `light` or `inverse`. Light is the default; missing,
blank, unrecognized, and non-string values retain the light presentation.

```php
$ran_admin_shell['color_scheme'] = 'inverse';
```

Light retains the WordPress Design System color tokens and their light
fallbacks (`--ran-admin-shell-nav-indicator` uses
`--wpds-color-stroke-interactive-neutral-strong`, falling back to `#6e6e6e`;
`--ran-admin-shell-nav-hover-indicator` uses `#767676`, clearing 3:1 against
flat `#fff`/`#fcfcfc` and their worst-case 0.08-opacity black background-image
composites). Inverse supplies a shell-scoped navy surface with light
foregrounds, borders, hover states (`--ran-admin-shell-nav-hover-indicator:
#73849e`), and focus indicators. Because no public WordPress or WPDS CSS custom
property supplies the classic `wp-admin` page background (`#f0f0f1`),
`.ran-admin-shell--inverse` binds `--ran-admin-shell-nav-indicator` to
`var(--ran-admin-shell-page-surface, #f0f0f1)` so the active 2px underline
forms an opaque notch matching the adjoining page surface rather than using
transparency. Consumers with a different adjoining canvas color can override
`--ran-admin-shell-page-surface` on an ancestor scope or on the shell itself.
Standalone `.ran-section-navigation--thin` tracks rendered outside the inverse
banner keep `--wp-admin-theme-color` (`#3858e9`) and never inherit the banner's
notch color. Inverse does not change the rest of the WordPress dashboard or
redefine public WordPress tokens. Typography, spacing, navigation behavior, and
optional-input structure remain the same in both.

The consumer supplies the appropriate `logo` asset for its chosen scheme.
Images are not automatically color-inverted. Forced-colors mode uses system
colors in either scheme.

## Tokens and WordPress UI

The stylesheet consumes public `--wpds-*` surface, foreground, stroke, spacing,
typography, and focus tokens matching the WordPress Design System token set. It
does not copy private component CSS or redefine WordPress tokens globally.
Literal fallbacks keep the distributed, unbuilt stylesheet usable without a
theme provider. The stylesheet's exception for
`plugin-wpds/no-token-fallback-values` is limited to that rule; token-name
validation and the remaining CSS checks stay active.

Consumers own style enqueueing on their exact screens. If WordPress registers
the `wp-theme` stylesheet, it can be used as a dependency. Check
`wp_style_is( 'wp-theme', 'registered' )` first: the presence of a newer npm
package does not establish an older installed WordPress runtime handle. Do not
inject a second document-wide token stylesheet into an existing admin screen.
Product styling remains consumer-owned and scoped to its pages.

This is native WordPress Design System integration. It does not load the React
`@wordpress/ui` package. Consumers adopting interactive WordPress UI components
own their pinned npm and runtime versions, build, theme provider, portals, and
exclusive DOM lifecycle.

## Sticky layout

The default identity row has a 64px minimum height and a 32px logo. Section
navigation uses a 48px row, regular 13px labels, 16px gaps, and a 2px
label-width current indicator. Identity and navigation use the same 24px
horizontal inset. Breadcrumb links retain 48px target heights. Long content
grows naturally, and long navigation scrolls horizontally. The entire identity
and navigation header sticks; no second header or cloned heading is created.

With the WordPress `admin-bar` body class, the sticky offset is 32px on desktop
and 46px from 601px through 782px. At 600px and below, the native toolbar
scrolls away, so the shell sticks at zero. Without that class, the offset is
zero. At viewport heights of 400px or less, the shell stays in normal flow to
keep content reachable. Consumers with customized toolbar geometry must adapt
the offset in their exact-screen stylesheet.

Keep the shell as a direct page-level sibling before `.wrap`. An ancestor with
scrolling or clipping overflow can change the sticky containing block. Native
Help and Screen Options stay above the shell; keep their positioned stacking
level higher than the shell's level 10. The admin toolbar, menus, and consumer
overlays retain their own higher layers.

Following content anchors and focused controls receive a default 192px scroll
margin. This includes room for a classic horizontal scrollbar at the responsive
46px toolbar breakpoint. For an unusually tall header, override
`--ran-admin-shell-scroll-margin` on the containing content scope and verify
focus and anchor destinations at the relevant viewport. This is a CSS
allowance, not runtime measurement of an arbitrary header.

The [opt-in notice placement](notice-placement.md) contract places global
notices and one native marker before the sticky header, owned inline page
notices below it, and form or row feedback beside its control. Partial and HTMX
responses do not render another header or marker.

## Adoption and verification

Consumers adopt updates through Composer (`require-dev`), explicit
`ran-admin-shell sync`, committing the synchronized files and provenance, and
verifying with `ran-admin-shell check --immutable`. Keep `vendor/` and this
package out of installable plugin archives.

See [Running checks](checks.md) for package-level PHP, CSS, distribution, and
standalone browser preview commands. Consumer adoption separately verifies
WordPress toolbar, sidebar, and Help behavior, notice relocation, focus and
anchors, mobile, RTL, zoom, overlays, and repeated navigation inside a real
WordPress installation.

## Where next

- [Opt-in notice placement](notice-placement.md): full-page global and inline
  notice composition.
- [Native contextual Help](native-help.md): screen help tabs and Screen Options
  stacking rules.
- [Running checks](checks.md): local quality, distribution, and preview
  commands.
- [Auxiliary drawers](auxiliary-drawers.md): current zero-drawer scope and
  extension requirements.
- [RAN Admin Shell](../README.md): package overview, setup, and usage examples.
