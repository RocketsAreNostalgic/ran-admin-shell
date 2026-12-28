# Auxiliary drawers

**RAN Admin Shell technical documentation** · Rockets Are Nostalgic

---

RAN Admin Shell ships no shared drawer markup, CSS, or JavaScript.

When a consumer has a real read-only side or top drawer use case, add the
feature as an explicit package extension. That change must ship zero, one, and
multiple drawer fixtures together and verify unique IDs, labeled controls,
keyboard operation, focus containment and return, Escape close, narrow and
short viewport behavior, RTL layout, reduced motion, and forced-color support.

An inline `<details>` element is a disclosure, not a drawer. Drawer descriptors
must not accept callbacks, forms, remote loaders, mutation authority, or an
arbitrary whole-view HTML slot.

## Where next

- [RAN Admin Shell](../README.md): package overview, setup, and usage examples.
- [Compact shell v2](v2-shell.md): current header, navigation, and token
  contracts.
- [Native contextual Help](native-help.md): screen help tabs and Screen Options
  integration.
