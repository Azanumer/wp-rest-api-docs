# WP REST API Docs

A Tools page that lists **every registered WordPress REST API route** —
methods, arguments, and whether each endpoint has a permission callback —
so you can audit what your site actually exposes. Export the lot as JSON.

## Features

- **Full route table** — every route from `rest_get_server()->get_routes()`,
  sorted by route then method, including core, theme and plugin routes.
- **Public-endpoint flag** — endpoints with no `permission_callback` are
  highlighted in red ("None — public"), so an accidentally open route
  stands out at a glance.
- **Filter** — substring search over route paths (e.g. `/wp/v2/users`).
- **JSON export** — one click downloads the whole table with a timestamp
  and site URL, for diffing across deploys or attaching to a security audit.
- **Stores nothing** — no options, no tables; uninstall is a no-op.

## Installation

1. Copy this folder to `wp-content/plugins/wp-rest-api-docs/`.
2. Activate **WP REST API Docs** in Plugins.
3. Go to Tools → REST API Docs.

## Requirements

- WordPress 5.0+
- PHP 7.4+

## License

MIT — see [LICENSE](LICENSE).
