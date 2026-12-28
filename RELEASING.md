# Releases

Release Please tracks the current version in `.release-please-manifest.json`,
updates `CHANGELOG.md`, and proposes the next semantic release pull request
from Conventional Commits on `main`. Tags use `vX.Y.Z`. Composer derives the
package version from the tag; there is no `version` field in `composer.json` or
the private `package.json`.

Use Conventional Commits to describe release impact. `feat` drives a minor
release; `fix` and `deps` drive a patch; a breaking change drives a major
release (use `feat!:` or a `BREAKING CHANGE:` footer). Review source, resource,
tool, and runtime dependency effects for release significance. Use `feat`,
`fix`, `deps`, or a supported breaking marker for a release-significant change.
Hidden types such as `chore`, `docs`, `test`, and `ci` are for work without
user-facing changes. Review the proposed version and changelog against the
actual changes.

The [shared Profile A workflow][profile] pinned in
`.github/workflows/release-please.yml` runs after the Quality workflow
completes on `main` and qualifies that run before proposing a release. It
dispatches Quality for the bot-created candidate so the pull request receives
the required checks.

Before merging a release pull request, independently review its exact base and
head SHAs, resolve or disposition findings, and verify required checks for that
same tuple. Ordinary pull requests use squash merge so the reviewed pull
request title drives Release Please, subject to the strict Quality requirement
without bypass. Quality checks the title against runtime Composer requirement
and shipped resource or tool changes; reviewers must classify other
release-significant changes. Merge Release Please pull requests only with
explicit owner authorization. After merge, `main` Quality must succeed before
the automation creates the tag and GitHub release; this is a separate decision
from preparing or reviewing the pull request.

The GitHub source archive is the package distribution input. Run `composer test`
against committed `HEAD`: it exports the archive, installs it into an isolated
Composer consumer, and verifies sync, immutable provenance, and development
dependency removal. This proof does not publish to Packagist, deploy a site, or
qualify a real consumer. Each consumer must separately review its exact lock
and provenance changes and verify its own plugin archive before adoption.

[profile]: https://github.com/RocketsAreNostalgic/.github/blob/main/docs/release/RELEASE_PROFILE_A.md
