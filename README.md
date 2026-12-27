# Dragonsys Garage Registry

A WordPress plugin that turns a site into a project-car log: vehicles, the parts
you've bolted to them, every timeslip, dyno runs, tracks, clubs and race series.

It's built on [Pods](https://wordpress.org/plugins/pods/), which is the only
dependency.

## What it does

Dragonsys Garage Registry sets up eleven content types: vehicles, modifications,
manufacturers, timeslips, dyno runs, season standings, tracks, clubs, event
types, race series and a modification-category taxonomy. Titles write
themselves, so a vehicle becomes `2002 Pontiac Firebird Trans Am`, a
modification `SLP Line Lock` and a timeslip `2020-05-09 21:45 Dark Phoenix`.

Weather is looked up for you. The temperature and density altitude come from the
track's coordinates and the time of the run, through Open-Meteo, and no API key
is needed.

Twenty display templates cover vehicle pages, the garage index, track pages and
the timeslip list. A car with no photo can get a generated illustration, either
from Pollinations (free) or from Gemini or OpenAI with a paid API key. The
colour scheme can be changed from one settings screen, and you can extend it to
the whole site if you like.

## Installing

1. Install and activate **Pods** first.
2. Install this plugin and activate it. On activation it imports the content
   structure and the display templates, and creates two pages: *The Garage* and
   *Timeslips*.
3. Go to Settings → Permalinks and press **Save Changes** to flush the URL
   rules.

If a `vehicle` pod already exists, activation skips the import rather than
overwriting anything.

## Upgrading

An upgrade deliberately does **not** re-import the content structure, which is
what stops it trampling a site in use. After updating, go to
**The Garage → Appearance** and press **Update content structure**, then reload
the page once. A notice on the Garage screens reminds you.

The garage's lists come from the plugin's own `[garage_registry_list]`
shortcode, so the plugin leaves every Pods setting alone and works with the Pods
dynamic features turned off. Versions before 1.3.0 switched on Pods' dynamic
features and its *Allow SQL clauses* setting at activation. If your site still
has them on, you can turn them off under **Pods Admin → Settings → Dynamic
Features**. When you update to 1.3.0, the Garage and Timeslips pages swap their
old `[pods]` shortcodes for the new one by themselves, and pressing **Update
content structure** brings the display templates along.

Version 1.2.2 renamed the plugin to Dragonsys Garage Registry, and it now
installs into a `dragonsys-garage-registry` folder. WordPress treats that as a
separate plugin, so deactivate the old Garage Registry before activating the new
one, then delete the old copy. Your content and settings stay where they are.

Updating from 1.1.x or earlier to 1.2.0 also renames the plugin's stored settings
and data from the old `dsg_` prefix to `garage_registry_`. That happens by itself on
the first page load after the update, so back up the database first. The bulk
media re-title and weather tools are run from **The Garage → Maintenance**.

## Documentation

- [`docs/install.md`](docs/install.md) covers features and full installation.
- [`docs/user-guide.md`](docs/user-guide.md) shows how to use the plugin, click
  by click.
- [`docs/technical-reference.md`](docs/technical-reference.md) has the
  implementation notes, the content model, and the Pods pitfalls that shaped
  the design.
- [`.github/CONTRIBUTING.md`](.github/CONTRIBUTING.md) explains how to report a
  bug, ask for a feature or send a pull request.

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
