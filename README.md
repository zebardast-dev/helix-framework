# Helix Framework

`zebardast-dev/helix-framework`

[![tests](https://github.com/zebardast-dev/helix-framework/actions/workflows/tests.yml/badge.svg)](https://github.com/zebardast-dev/helix-framework/actions/workflows/tests.yml)

A config-driven WordPress framework for modern theme development.

Built on Laravel's Illuminate components — Blade templating, dependency injection, service architecture, console commands, and a debug inspector — without leaving the WordPress ecosystem.

## Requirements on `main`

- PHP 8.2 or later
- WordPress 6.0+
- Composer

The version constraints allow Illuminate 10, 11 or 12. Composer selects a
version compatible with your PHP runtime and its dependency security policy.

## Install a tagged release

Run this from your theme directory. Helix Framework is a Composer library for themes, not a standalone WordPress plugin or theme to activate.

```bash
composer require zebardast-dev/helix-framework
```

This installs a compatible tagged release. Features and requirements already merged into `main` reach stable Composer installs only after a new tag is published. Check the [releases](https://github.com/zebardast-dev/helix-framework/releases) and [changelog](CHANGELOG.md) for the intended version.

## Usage

```php
// functions.php
require_once __DIR__ . '/vendor/autoload.php';

$app = Helix\Framework::create(__DIR__);
```

See [helix-starter](https://github.com/zebardast-dev/helix-starter) for a full working theme example.

## Verification

From a fresh Framework checkout:

```bash
composer install
composer check-platform-reqs
composer audit --locked
composer test
```

The merged PHP 8.2 change passed a clean Composer install, platform and security checks, and 129 PHPUnit tests (215 assertions) on PHP 8.2.36. After merging, the exact Framework and Starter source passed an activation, homepage, and single-post smoke test on WordPress 6.9.4 / PHP 8.2.36. These are test results, not a list of every supported server configuration.

## Security

The theme directory is served over HTTP, so anything the framework reads or
writes inside it must be blocked at the web server level.

Helix drops a deny rule and an empty `index.php` into `storage/cache/` on boot,
which covers Apache. **`.env` is not covered** — it holds credentials and must
be denied explicitly:

```nginx
# nginx
location ~ /\.env { deny all; }
```

```apache
# Apache — theme root .htaccess
<Files ".env">
    Require all denied
</Files>
```

Keeping `.env` outside the document root and pointing the theme at it is safer
still. The Inspector is limited to users with `manage_options` and refuses to
run when `WP_DEBUG` is off or the environment resolves to production/staging.

## Changelog

See [CHANGELOG.md](CHANGELOG.md). Version 1.1.0 fixes a stored XSS flaw present
in every 1.0.x release — upgrade if you are still on one of those.

## Documentation

Start with the [Helix Starter quick start](https://github.com/zebardast-dev/helix-starter#quick-start), then use the [public documentation portal](https://helix.runflare.run/) for guides. The current source branch and the published docs can describe different versions; check the changelog when they differ.

## Credits

Helix Framework was developed through a human-AI collaborative workflow.

- **Architecture & Product Direction:** Mostafa Zebardast
- **Idea & Research:** Mostafa Zebardast ([@zebardast-dev](https://github.com/zebardast-dev)), Amirhossein Zebardast ([@amirz-dev](https://github.com/amirz-dev))
- **Implementation & Coding:** Mostafa Zebardast & Claude (Anthropic)
- **Review & Refinement:** AI-assisted

*This project reflects human-led design decisions, with AI utilized as a development partner for drafting, research, and implementation.*

## License

MIT
