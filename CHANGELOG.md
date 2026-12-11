# Changelog

All notable changes to this project are documented here.

The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and
this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [2.0.0] - 2026-12-11

### Changed

- PHP 8.2 is now the minimum supported version. Use the previous major if your site cannot upgrade PHP yet.
- Resolve asset paths from the Starter configuration and keep conditional preloads scoped to the pages that use them.

### Fixed

- Use native WordPress content rendering for password-protected posts.
- Use WooCommerce's native product state and price output.
- Correct CLI help routing, theme version reporting, and an Inspector deprecation.

### Security

- Keep Blade exception details out of public responses. When debug logging is enabled, emit only a fixed diagnostic marker.

## [1.2.1] - 2026-08-22

### Fixed

- **A class named in `config/app.php` that no longer exists took the whole site
  down.** `bootServices()` called `$app->make()` on every configured class name
  without checking it resolves, so a single stale entry raised an uncaught
  `BindingResolutionException` on every request. Removing `Theme\Sidebars` and
  `Support\Cleanup` in 1.1.0 triggered exactly this for anyone whose theme still
  listed them — helix-starter did. Unknown classes are now skipped, and logged
  when `WP_DEBUG` is on. Behaviour is otherwise unchanged: the removed classes
  had empty bodies. Applies to `services`, `providers`, `post_types`,
  `upload_handlers` and `on_switch_theme`.

## [1.2.0] - 2026-08-22

### Changed

- `illuminate/*` constraints widened to `^10.0 || ^11.0 || ^12.0`. Laravel 10 no
  longer receives security fixes, and the old constraint pinned every consumer
  to it. The older Illuminate line remained allowed in that release. No source
  changes were needed — the suite
  passes unmodified against 10.49, 11.51 and 12.67.
- The README called the project Helix Framework in the title and HelixPress
  under Documentation and Credits; it now uses one name throughout.

### Added

- Coverage for the Blade bootstrap, taking the suite from 108 to 120 tests.
  `Framework::bootBlade()` wires Illuminate's view stack by hand rather than
  through a service provider, which makes it the part most exposed to an
  Illuminate upgrade, and nothing covered it. Components whose `render()`
  returns a raw template string are pinned as unsupported — that path resolves
  `config` out of the container, which `bootBlade()` does not bind.
- A CI job pinning the lowest dependency set on current PHP, so illuminate 10
  stays covered now that "highest" resolves to illuminate 12 from PHP 8.2 up.
- `CHANGELOG.md`.

## [1.1.0] - 2026-08-22

Security release. **All 1.0.x versions are affected** by a stored XSS flaw in the
SVG upload sanitizer.

### Security

- **Stored XSS through SVG uploads.** The sanitizer walked child elements only,
  so attributes on the root `<svg>` element were never filtered and
  `<svg onload="…">` passed through untouched. `foreignObject` was also
  unreachable in the blocklist, because the entry kept its capital `O` while the
  comparison lowercased the tag name. Any account able to upload media could
  store a payload that runs when the file is opened. Affects themes that
  register `Helix\Media\Handlers\SvgHandler`.
- The sanitizer was rewritten: the root element is cleaned, a `DOCTYPE` is
  rejected, `LIBXML_NOENT` is gone, SMIL animations that retarget event handlers
  or URL attributes are dropped, `<style>` content and `style` attributes are
  filtered, and URL schemes are checked against an allowlist rather than only
  rejecting `javascript:`.
- **Upload sanitizers were skipped on sideloads.** Handlers only ran on
  `wp_handle_upload_prefilter`, so media imports and uploads from a URL stored
  unsanitized files. The filter suppressing WordPress's content-based MIME
  verification now also requires `upload_files`.
- **The Inspector exposed internals to anonymous visitors.** It rendered on
  `wp_footer` with no capability check, publishing SQL statements, active plugin
  versions, the table prefix and server details. Output now requires
  `manage_options`. The production guard read `WP_ENVIRONMENT_TYPE` only as a
  constant and missed the environment-variable form; it now goes through
  `wp_get_environment_type()`.
- **Compiled templates were readable over HTTP.** `storage/cache/` holds
  executable PHP inside the theme directory. Boot writes a deny rule and an
  empty `index.php` there. `.env` still needs a web server rule — see the README.
- **The template cache could be flooded.** The key hashed `REQUEST_URI`, so any
  throwaway query string grew `wp_options` without bound. It is now derived from
  the resolved query context.
- **Path traversal in `svg()`.** The icon name reached the assets path unchecked.
- Script attributes and preload links are escaped; `.env` values no longer land
  in `$_SERVER`; `make:` commands reject names that are not bare identifiers.

### Fixed

- Discovery caches are written atomically and validated on read. Both maps were
  written with a plain `file_put_contents` and then `require`d, so a concurrent
  request could execute a half-written script and fatal.
- Nested view composers resolve. `ComposerDiscovery` used only the basename,
  producing the wrong class name for any composer in a subdirectory.
- Component aliases are correct on Windows. Paths built with forward slashes
  were compared against pathnames joined with `DIRECTORY_SEPARATOR`, so a nested
  component resolved to `nav\-menu` instead of `nav.menu`.
- `src/helpers.php` returns instead of calling `exit` when loaded outside
  WordPress. As an autoload `files` entry it killed every CLI script, static
  analysis run and test process before its own bootstrap.

### Added

- PHPUnit suite — 108 tests, no WordPress install required. Run `composer test`.
- CI across multiple PHP versions with a lowest-dependency job and a Windows job, plus a
  weekly dependency audit.
- `Helix\View\DiscoveryCache` for atomic reads and writes of the generated maps.

### Removed

- `Helix\Theme\Sidebars`, `Helix\Support\Cleanup` and
  `Helix\Modules\Elementor\Elementor` — all three were empty class bodies. The
  `app.modules.elementor.enabled` flag that instantiated the last one is gone
  with it.

### Upgrading

Drop-in for every documented use. Four things to know:

1. The Inspector panel now requires `manage_options` — sign in as an
   administrator if it disappeared.
2. SVG files carrying a `DOCTYPE` are now rejected, and `<style>` blocks with
   `@import` are emptied. Some design tools emit a `DOCTYPE`; re-save without it.
3. Existing template-cache transients are orphaned by the new key format. They
   expire on their own, or run `php helix cache:clear`.
4. The three removed classes were empty, so nothing can depend on their
   behaviour, but the class names no longer exist.

## [1.0.3] - 2026-07-18

### Changed

- README content and a tidier `.gitignore`.

## [1.0.2] - 2026-07-04

### Fixed

- `make:post-type` produced a doubled plural (`Videosss` for input `Videos`).
- `make:post-type` pointed at a non-existent `core/post-types.php`; the correct
  location is `config/app.php` under `post_types`.

### Changed

- README: corrected package name, added credits and a documentation roadmap.

## [1.0.1] - 2026-07-03

### Added

- MIT license.

### Changed

- Package renamed to `zebardast-dev/helix-framework`.

## [1.0.0] - 2026-07-03

Initial release.

### Added

- `Framework::create()` bootstrapping with `.env` and `config/` loading,
  `PathResolver` and a basePath-aware `Application` container.
- Blade rendering with component and view composer auto-discovery, and a
  WordPress template hierarchy resolver.
- `QueryBuilder`, `PostCollection`, post models and `BaseRepository`.
- Custom post type base class, plus `Action` and `Filter` facades.
- Asset pipeline with conditional loading.
- Media upload handlers, including SVG.
- CLI kernel with `make:` generators, `db:seed` and cache commands; seeders with
  Faker integration.
- Inspector debug panel with performance, query, view, SEO, error, hook and
  environment collectors.

[Unreleased]: https://github.com/zebardast-dev/helix-framework/compare/v2.0.0...HEAD
[2.0.0]: https://github.com/zebardast-dev/helix-framework/compare/v1.2.1...v2.0.0
[1.2.1]: https://github.com/zebardast-dev/helix-framework/compare/v1.2.0...v1.2.1
[1.2.0]: https://github.com/zebardast-dev/helix-framework/compare/v1.1.0...v1.2.0
[1.1.0]: https://github.com/zebardast-dev/helix-framework/compare/v1.0.3...v1.1.0
[1.0.3]: https://github.com/zebardast-dev/helix-framework/compare/v1.0.2...v1.0.3
[1.0.2]: https://github.com/zebardast-dev/helix-framework/compare/v1.0.1...v1.0.2
[1.0.1]: https://github.com/zebardast-dev/helix-framework/compare/v1.0.0...v1.0.1
[1.0.0]: https://github.com/zebardast-dev/helix-framework/releases/tag/v1.0.0
