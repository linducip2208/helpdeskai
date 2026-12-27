# Third-Party Licenses

HelpdeskAI itself is **commercial proprietary software** (see [LICENSE](LICENSE)).
That proprietary license applies to HelpdeskAI's own code — **not** to the
third-party packages listed below, which remain governed by their respective
licenses. Dependency LICENSE files are not removed or altered.

Version snapshot generated from `composer licenses` + `npm list --depth=0` (2026-12-27). Regenerate after dependency updates with:

```bash
composer licenses
npm list --depth=0
```

## PHP (Composer)

| Package | Version | License |
|---|---|---|
| bacon/bacon-qr-code | v3.0.0 | BSD-2-Clause |
| barryvdh/laravel-dompdf | v3.1.2 | MIT |
| doctrine/dbal | 4.6.0 | MIT |
| dompdf/dompdf, php-font-lib, php-svg-lib | v3.1.6 / 1.0.2 / 1.0.2 | LGPL-2.1 / LGPL-2.1-or-later / LGPL-3.0-or-later |
| dragonmantank/cron-expression | v3.6.1 | MIT |
| laravel/framework, breeze, reverb, sanctum, socialite, tinker | v13.49.0 / v2.4.3 / v1.15.0 / v4.5.0 / v5.33.0 / v3.2.0 | MIT |
| larastan/larastan (dev) | v3.16.0 | MIT |
| laravel/pail, pao, pint (dev) | v1.3.0 / v1.1.7 / v1.33.0 | MIT |
| league/commonmark, config, flysystem, uri | 2.11.5 / v1.2.0 / 3.36.0 / 7.10.1 | BSD-3-Clause / MIT |
| mockery/mockery (dev) | 1.6.15 | BSD-3-Clause |
| nette/schema, nette/utils | v1.4.0 / v4.1.6 | BSD-3-Clause, GPL-2.0-only, or GPL-3.0-only |
| phpoffice/phpspreadsheet | 5.13.0 | MIT |
| phpunit/phpunit (dev) | 12.5.51 | BSD-3-Clause |
| spatie/laravel-permission | 7.4.2 | MIT |
| symfony/* | v7.4.x | MIT |
| vlucas/phpdotenv | v5.8.1 | BSD-3-Clause |
| Remaining transitive packages | See `composer licenses` | MIT / BSD / Apache-2.0 and listed copyleft licenses |

Full authoritative list: run `composer licenses` in this repository.

## JavaScript (npm, bundled locally via Vite — no CDN)

| Package | Version | License |
|---|---|---|
| @fontsource-variable/manrope | 6.0.0 | OFL-1.1 |
| @tabler/core | 1.6.1 | MIT |
| alpinejs | 3.15.12 | MIT |
| chart.js | 4.6.4 | MIT |
| axios | 1.23.0 | MIT |
| laravel-echo | 2.5.0 | MIT |
| pusher-js | 8.6.0 | MIT |
| @playwright/test | 1.66.1 | Apache-2.0 (development/test only) |
| vite, laravel-vite-plugin, concurrently | 8.4.6 / 3.1.0 / 9.2.5 | MIT (build-time) |

## Notes

- Copyleft-licensed code (LGPL/GPL components above) is used as **unmodified libraries**; their licenses do not transfer to HelpdeskAI's own code.
- ApexCharts 7.8.0 was removed in v1.5.2 after its bundled license terms identified an OEM license requirement for interactive charts redistributed in third-party products. The analytics trend chart now uses Chart.js under MIT.
- No dependency is re-licensed as proprietary by this project.
