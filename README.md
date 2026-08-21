# Helix Framework

`zebardast-dev/helix-framework`

[![tests](https://github.com/zebardast-dev/helix-framework/actions/workflows/tests.yml/badge.svg)](https://github.com/zebardast-dev/helix-framework/actions/workflows/tests.yml)

A config-driven WordPress framework for modern theme development.

Built on Laravel's Illuminate components — Blade templating, dependency injection, service architecture, console commands, and a debug inspector — without leaving the WordPress ecosystem.

## Requirements

- PHP 8.1+
- WordPress 6.0+
- Composer

## Installation

```bash
composer require zebardast-dev/helix-framework
```

## Usage

```php
// functions.php
require_once __DIR__ . '/vendor/autoload.php';

$app = Helix\Framework::create(__DIR__);
```

See [helix-starter](https://github.com/zebardast-dev/helix-starter) for a full working theme example.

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

See [CHANGELOG.md](CHANGELOG.md). The current release fixes a stored XSS flaw
present in every 1.0.x version.

## Documentation

Welcome to the HelixPress documentation.

The full documentation is currently being prepared. In the meantime, you can use the official docs portal below to explore the available guides and topics.

**Official Documentation:**  
[https://helix.runflare.run/](https://helix.runflare.run/)

### Topics coming soon

- Getting Started
- Configuration
- Blade Templates
- Components
- View Composers
- Models and Queries
- Assets
- Custom Post Types
- CLI and Seeders
- Inspector
- WooCommerce
- Actions and Filters
- File Uploads

## Credits

HelixPress was developed through a human-AI collaborative workflow.

- **Architecture & Product Direction:** Mostafa Zebardast
- **Idea & Research:** Mostafa Zebardast ([@zebardast-dev](https://github.com/zebardast-dev)), Amirhossein Zebardast ([@amirz-dev](https://github.com/amirz-dev))
- **Implementation & Coding:** Mostafa Zebardast & Claude (Anthropic)
- **Review & Refinement:** AI-assisted

*This project reflects human-led design decisions, with AI utilized as a development partner for drafting, research, and implementation.*

## License

MIT
