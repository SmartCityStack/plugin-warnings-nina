# NINA warning source

`smartcitystack/plugin-warnings-nina` adds regional NINA warning feeds to the
SmartCityStack backend.

## Installation

The plugin requires PHP 8.5 or later within PHP 8, Laravel 13, and a
SmartCityStack backend that provides `WarningSource`, `SourceRegistry` and
the NINA region settings. Run from that backend:

```bash
composer config repositories.nina vcs https://github.com/SmartCityStack/plugin-warnings-nina.git
composer require "smartcitystack/plugin-warnings-nina:^0.1"
```

Laravel registers the source as `nina` through package discovery.

## Region settings and warnings

The plugin registers GET and PUT /api/v1/warning/nina/regions. PUT requires an administrator token. Configure district-level region keys in the Admin Panel or through
`PUT /api/v1/warning/nina/regions`. An empty list disables NINA requests.

`GET /api/v1/warning` retrieves NINA warnings on demand, with a one-minute
cache per region. The backend merges the external warnings with manual
warnings and reports unavailable regions. No scheduler is required for NINA.

The plugin is distributed under the [MIT License](LICENSE).
