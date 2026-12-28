# Native contextual Help

**RAN Admin Shell technical documentation** · Rockets Are Nostalgic

---

Contextual Help belongs to each consumer because its copy, links, capabilities,
and screen lifecycle are product-specific.

Capture the return value from `add_options_page()` (or the corresponding menu
registration function), then register tabs on `load-$hook_suffix`. Add a
sidebar only when at least one valid tab exists; WordPress does not expose the
Help control for a sidebar by itself. A consumer with no Help content registers
no callback, tabs, or sidebar.

The shared shell never replaces WordPress Help or Screen Options.

For the native controls to appear over a full-width shell, render the shell as
a direct page-level sibling before opening the consumer's `.wrap`. The package
offsets WordPress's responsive `#wpcontent` start padding using logical margins
that support both LTR and RTL layouts. Because the header is sticky, avoid an
overflow ancestor that would change its containing block. The consumer's
exact-screen stylesheet should give `#screen-meta-links` a positioned stacking
level above the shell. When Help opens, WordPress's panel remains in normal
flow above the shell. See [Sticky layout](v2-shell.md#sticky-layout) for
toolbar offsets, short viewports, and focused-content scroll margins.

## Where next

- [Compact shell v2](v2-shell.md): header inputs, sticky layout, and toolbar
  offsets.
- [Opt-in notice placement](notice-placement.md): full-page global and inline
  notice composition.
- [RAN Admin Shell](../README.md): package overview, setup, and usage examples.
