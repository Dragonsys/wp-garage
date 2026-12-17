# Garage Registry

A WordPress plugin that turns a site into a project-car log: vehicles, the parts
you've bolted to them, every timeslip, dyno runs, tracks, clubs and race series.

Built on [Pods](https://wordpress.org/plugins/pods/), which is the only
dependency.

## What it does

- **Eleven content types** — vehicles, modifications, manufacturers, timeslips,
  dyno runs, season standings, tracks, clubs, event types, race series and a
  modification-category taxonomy.
- **Titles write themselves.** Vehicles become `2002 Pontiac Firebird Trans Am`,
  modifications `SLP Line Lock`, timeslips `2020-05-09 21:45 Dark Phoenix`.
- **Weather is looked up automatically.** Temperature and density altitude are
  pulled from the track's coordinates and the time of the run, via Open-Meteo.
  No API key.
- **Twenty display templates** covering vehicle pages, the garage index, track
  pages and the timeslip list.
- **Optional vehicle illustrations** generated for cars with no photo
  (Pollinations free, or Gemini / OpenAI with a paid API key).
- **A colour scheme you can change** from one settings screen, optionally
  extended to the whole site.

## Installing

1. Install and activate **Pods** first.
2. Install this plugin and activate it. On activation it imports the content
   structure, the display templates, and creates two pages: *The Garage* and
   *Timeslips*.
3. Settings → Permalinks → **Save Changes** to flush the URL rules.

If a `vehicle` pod already exists, activation skips the import rather than
overwriting anything.

## Upgrading

An upgrade deliberately does **not** re-import the content structure — that's
what stops it trampling a site in use. After updating, go to
**The Garage → Appearance** and press **Update content structure**, then reload
the page once. A notice on the Garage screens reminds you.

Updating from 1.1.x or earlier to 1.2.0 also renames the plugin's stored settings
and data from the old `dsg_` prefix to `garage_registry_`. That happens by itself on
the first page load after the update, so back up the database first. The bulk
media re-title and weather tools are run from **The Garage → Maintenance**.

## Documentation

- [`docs/install.md`](docs/install.md) — features and full installation
- [`docs/user-guide.md`](docs/user-guide.md) — how to use it, click by click
- [`docs/technical-reference.md`](docs/technical-reference.md) — implementation notes,
  the content model, and the Pods pitfalls that shaped the design

## Requirements

| | |
|---|---|
| **Required** | Pods (free) |
| WordPress | 6.7 or newer |
| PHP | 8.4 or newer |
| Outbound HTTP | Needed for the weather lookup and image generation |

WordPress 6.5 and newer reads Pods as a required plugin from the plugin header and will not activate Garage Registry until Pods is active.

Requires WordPress 6.7 or newer, tested up to 7.2, with Pods 3.3.9.1 on Twenty
Twenty-Five. PHP 8.4 is the minimum: the automated checks lint the code on PHP
8.4, 8.5 and 8.6 and run the PHPUnit test suite on 8.4 (see
[`docs/technical-reference.md`](docs/technical-reference.md#running-the-tests)).
