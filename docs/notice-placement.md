# Opt-in notice placement

**RAN Admin Shell technical documentation** · Rockets Are Nostalgic

---

Ownership, audience, and placement are separate decisions. A plugin-owned
urgent warning may legitimately appear on unrelated admin screens. The feature
owns its urgency, dismissal, snooze, acknowledgment, persistence, concurrency,
and operational policy. The consumer owns exact-screen and capability checks,
escaping, hooks, explicit ownership, capture where necessary, and contextual
rendering. RAN Admin Shell supplies this composition and passive spacing only.

On an explicitly adopted full page, render this after WordPress has emitted its
ordinary global notice hooks, immediately before the synchronized shell:

```html
<div class="ran-admin-shell-notices">
	<hr class="wp-header-end">
</div>
```

Render the synchronized shell next (including its one page `<h1>` and
navigation), then the consumer's `.wrap`, with owned page notices marked
`.inline`. Keep form and row feedback inline beside the controls or operation
it describes. Partial and HTMX responses render only their context, without
another shell or marker. The consumer may retain its existing queue for
explicitly owned, escaped output. Do not buffer, suppress, or replay global
hooks, call `admin_notices` again, or infer ownership from callback names,
severity, classes, or plugin identity.

Remove the old post-shell `.wp-header-end`. Exactly one native marker must
exist on the full page. WordPress `common.js` moves ordinary `div.notice`,
`div.updated`, and `div.error` elements, excluding `.inline` (and legacy
`.below-h2`), after that marker. Two markers can cause jQuery insertion to
clone notices; a post-shell marker routes unrelated notices below navigation.
Server ordering alone does not prove browser placement. Native dynamic notice
producers also use this marker; verify their actual insertion paths. The shell
installs no JavaScript manager.

Before JavaScript runs, global notices emitted by WordPress precede the
destination and shell. After native relocation, they sit inside the destination
and stay before the shell. Owned inline page notices start below navigation and
stay there. The opt-in CSS gives each global notice bottom separation and
aligns it with the inline inset of core's `.wrap`: 2px start and 20px end on
desktop, 0 start and 12px end at 782px and below, mirrored by logical
properties in RTL. The destination takes that inset and its relocated notices
drop core's 15px side margins, matching notices inside `.wrap`. Other notices
before the destination take the same inset. Core's update nags are excluded and
keep core's own margins: `.update-nag.notice` shares the desktop inset but
takes core's responsive `.notice` margins (0 on both sides) at 782px and below,
while the legacy `#update-nag` keeps 2px start and 20px end at every width. The
destination never takes `.wrap`'s top margin. It establishes a formatting
context and hides the marker; empty, HTML-hidden, CSS-hidden, and removed
notices therefore contribute no reserved spacing. It does not test visibility
with `:not([hidden])`, which would still count CSS-hidden notices. The
pre-destination selector uses `:has()`, supported by current
WordPress-supported browsers. The destination and its global notices clear
WordPress's floated Screen Options and Help controls before and after
relocation. An empty destination adds no notice gap, though the native controls
still need their own row above the shell. The direct-sibling notice/header rule
remains for unadopted consumers; the destination breaks that adjacency
deliberately. Consumers adopting this destination should retire any local broad
sibling spacing override that duplicates it while keeping hidden and
mixed-state regressions.

The destination must remain a direct child of `#wpbody-content`, immediately
before the shell. Do not put the shell inside `.wrap` or give the destination
`.wrap`'s top margin; it shares only `.wrap`'s inline inset. Preserve native
Screen Options and Help along with the consumer's existing exact-screen
stacking rules. Full-width shell offsets remain 20px desktop and 10px mobile.
No renderer option, shared PHP symbol, synchronization schema, runtime service,
state, or asset enqueue is added. Name-only and invalid or absent optional
renderer inputs retain their structure; adoption is consumer markup.

## Verification and consumer adoption

`fixtures/notice-placement.php` provides a standalone full-page composition
preview with simplified native styling and inert Help and Screen Options
controls. It covers global-only, owned-only, combined, empty, hidden, mixed,
CSS-hidden, and dismissed states across `notice`, `updated`, `error`, and
core's modern and legacy update nags. It is package fixture evidence, not an
installed WordPress acceptance claim. `tests/NoticeCascadeContractTest.php`
checks every shipped rule alongside core's notice and inset rules for desktop
and narrow LTR and RTL viewports before JavaScript, after relocation, and with
no global notices.

Before adopting an updated revision in a plugin, run `composer check` and
`pnpm check` here, then synchronize through the consumer's Composer lock,
`ran-admin-shell sync`, and `ran-admin-shell check --immutable` workflow
without editing generated copies directly. Verify JavaScript on and off, native
notice relocation and dynamic notices, desktop and mobile viewports, LTR and
RTL, empty/hidden/mixed/dismissed spacing, single `.wp-header-end` marker and
`<h1>`, and native Help and Screen Options in a real WordPress installation.

## Where next

- [Compact shell v2](v2-shell.md): header inputs, tokens, and sticky layout.
- [Native contextual Help](native-help.md): screen help tabs and Screen Options
  stacking rules.
- [Running checks](checks.md): local quality, distribution, and preview
  commands.
- [RAN Admin Shell](../README.md): package overview, setup, and usage examples.
