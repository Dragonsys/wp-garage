# Dragonsys Garage Registry — Technical Reference

Implementation notes for the plugin: how the content model is shaped, how the
display layer works, what the automatic behaviours do, and the Pods-specific
traps that shaped the design.

For installation and day-to-day use, see [`install.md`](install.md) and
[`user-guide.md`](user-guide.md).

---

## Contents

1. [Architecture](#architecture)
2. [Content model](#content-model)
3. [Display layer](#display-layer)
4. [Derived titles](#derived-titles)
5. [Track weather and density altitude](#track-weather-and-density-altitude)
6. [Vehicle illustrations](#vehicle-illustrations)
7. [Appearance](#appearance)
8. [Edit screen behaviour](#edit-screen-behaviour)
9. [Install, upgrade and migration](#install-upgrade-and-migration)
10. [Working with Pods — pitfalls](#working-with-pods--pitfalls)
11. [Running the tests](#running-the-tests)
12. [Version history](#version-history)

---

## Architecture

The plugin is a thin layer over [Pods](https://wordpress.org/plugins/pods/).
Pods owns the content types, the fields and the template engine; the plugin
ships the definitions and adds the behaviour Pods does not provide.

```
garage-registry.php          plugin header (Requires Plugins: pods), version constant, Pods dependency guard
includes/
  install.php                activation: package import, page creation, Pods settings
  structure.php              deliberate re-import for existing installs
  titles.php                 derived post titles and slugs
  weather.php                Open-Meteo lookup and density altitude
  vehicle-images.php         generated illustrations, the image-type check, settings screen
  appearance.php             colour settings, layout import, template refresh
  manufacturers.php          manufacturer list, migration, Add New control
  vehicle-picker.php         disambiguating labels in vehicle relationship fields
  editor.php                 forces the Pods form, hides redundant meta boxes
  hp-inline.php              puts the horsepower unit dropdown beside the number
  prefix-migration.php       one-time move of stored data to the garage_registry_ prefix
  media-titles.php           filename-derived attachment titles, and an admin-only
                             re-title tool (admin-post.php?action=garage_registry_retitle_media,
                             a dry run unless garage_registry_go is set); names come from the
                             uploaded original, not the "-scaled" copy WordPress stores
  maintenance.php            The Garage > Maintenance page: nonce links to the admin-only tools
data/
  garage-package.json        the complete Pods package: 11 types, 20 templates
  look.json                  block templates, parts, menu, global styles
  pages.json                 the Garage and Timeslips pages
.wordpress-org/              WordPress.org directory assets: screenshots, icon and banner
                             (generated; not in the release zip)
.github/workflows/check.yml  CI: lint, PHPStan, PHPUnit and the SonarQube Cloud scan
.github/CONTRIBUTING.md      how to report a bug, request a feature or send a pull request
                             (nothing under .github/ is in the release zip)
tests/                       PHPUnit unit tests (development only, not in the release zip)
  Unit/                      the test classes and their TestCase base
  Support/                   FakeWpdb and JsonSent test doubles
  Stubs/                     WP_Error and Pods_Migrate_Packages stand-ins
  bootstrap.php              loads Composer, defines the constants, loads the includes
composer.json, composer.lock, phpunit.xml.dist, phpstan.neon.dist, sonar-project.properties
                             development tooling, also left out of the release zip
```

The release zip is built with `git archive`, and `.gitattributes` leaves the
development files out of it.

Load order matters. The plugin folder, `dragonsys-garage-registry`, sorts before `pods` alphabetically, so
a file-scope `function_exists( 'pods_api' )` check runs before Pods exists and is
always false. Every Pods-dependent include is therefore required on
`plugins_loaded` at priority 5. When this goes wrong it is easy to miss: the
front end looks perfect, because Pods renders the templates itself, while the
settings page 404s and the admin JavaScript never runs.

### Where the data lives

Everything is standard WordPress. Records are rows in `wp_posts`; fields are rows
in `wp_postmeta` keyed by the field name. Relationships are additionally stored
in Pods' `wp_podsrel` table.

That dual storage is the single most important fact about this schema. Writing
relationship meta directly leaves `podsrel` empty, which produces records that
look correct in the database and render blank on the front end.

---

## Content model

Eleven types: nine post types, two taxonomies.

| Type | Slug | Public | Purpose |
|---|---|---|---|
| Vehicles | `vehicle` | yes | The cars |
| Modifications | `modification` | no | Parts fitted to one or more vehicles |
| Timeslips | `race_result` | yes | Individual drag strip passes |
| Dyno Runs | `dyno_run` | no | Dyno sessions |
| Season Standings | `season_standing` | no | Championship placings |
| Tracks | `track` | yes | Venues, with coordinates and elevation |
| Clubs | `club` | yes | Reference |
| Event Types | `event_type` | yes | Reference |
| Race Series | `race_series` | yes | Reference |
| Mod Categories | `mod_cat` | taxonomy | Groups modifications on the vehicle page |
| Manufacturers | `mfg` | taxonomy | Shared brand list, carries a website URL |

> **The Timeslips pod is internally named `race_result`** and its fields are
> `result_*`. Pods will not rename a pod slug after creation: the input accepts
> a new value and silently keeps the original. The public URL was changed with
> **Custom Rewrite Slug** (`rewrite_custom_slug: "timeslip"`) instead. The
> mismatch is cosmetic, and fixing it would mean deleting and recreating the pod.

### Vehicle

The identity group holds `year`, `make`, `model`, `nickname`, `tagline`,
`ownership_status`, `display_order`, `vin`, `color`, `weight_lbs` and `overview`.

The powertrain group holds `engine_type`, `engine_detail`, `horsepower`,
`hp_type`, `torque`, `fuel_type`, `drivetrain_type`, `transmission_type`,
`transmission_detail` and `rear_gear`.

Partsbin, Wishlist & Photos holds `partsbin`, `wishlist`, `external_links`,
`videos` and `gallery`.

`horsepower`, `torque` and `weight_lbs` store **bare numbers**. They were
originally Plain Number fields, which silently stripped typed units such as
"whp" and "lbs"; they became Plain Text so units could be typed, and then moved
back to bare numbers with the unit supplied at display time. `hp_type` is a
dropdown (`bhp|Advertised (bhp)`, `whp|Measured (whp)`) rendered inline beside
the number.

`ownership_status` drives which section of the Garage page a vehicle appears in.
Both sponsor states map to *Other Vehicles*:

```
owned|Currently Owned          previous|Previously Owned
sold|Sold                      sponsor_current|Sponsor - Current
sponsor|Sponsor - Previous     wanted|Wanted
other|Other
```

> When a dropdown's labels change but the stored values do not, no data
> migration is needed and the front end updates by itself, because a pick
> field's magic tag renders the **label**, not the value.

### Modification

`mod_vehicle` (relationship → vehicle, **multi-select**), `mod_part`,
`mod_mfg` (relationship → `mfg` taxonomy), `mod_part_number`, `mod_cost`,
`mod_notes`, `mod_part_link`.

Category is a taxonomy (`mod_cat`), not a field. That matters: assignments follow
the term ID, so renaming a category updates every modification using it. The
original design stored a text key in postmeta, where renaming silently orphaned
every record that referenced it.

The manufacturer website lives on the **term**, not on each part, so it is
entered once per brand.

### Timeslip (`race_result`)

The fields follow a printed slip. The run group holds `result_vehicle`,
`result_date` (date **and time**), `result_track`, `result_temp`, `result_da`,
`result_lane` and `result_dialin`.

The increments are `result_rt`, `result_sixty`, `result_330`,
`result_eighth_et`, `result_eighth_mph`, `result_thousand`, `result_et` and
`result_mph`.

Result and context come in as `result_win`, `result_notes`,
`result_event_type`, `result_series`, `result_club`, `result_event`,
`result_class` and `result_image`.

`result_et` and `result_mph` mean **quarter mile**. They predate the 1/8 and
1000 ft fields, which is why they are not named `result_quarter_*`.

The time on `result_date` matters, because the weather lookup uses it.

### Track

`track_location`, `track_coords` (`"lat, long"`), `track_elevation` (ft),
`track_length` (`quarter` / `eighth` / `other`), `track_length_other`,
`track_status`, `track_radio`, `track_website`, `track_facebook`, `track_notes`,
`gallery`.

`track_length` selects which columns the track page renders.
`track_length_other` appears through Pods **Conditional Logic**, which matches on
the stored **value** (`other`), not the label or an ID.

Coordinates and elevation are what the density altitude calculation needs. With
no coordinates there is no lookup at all. A blank elevation is read as 0 ft, the
same as a literal 0, so the density altitude comes out as if the venue were at
sea level, so fill it in rather than leave it blank.

---

## Display layer

Twenty Pod Templates render the front end. Detail pages are generic: WordPress
resolves the slug to a post ID, Pods loads that record, the template renders it.
One template serves any number of records.

### Every public post type needs two templates

1. A **Pods template** attached through Auto Template Options (`pfat_enable`,
   `pfat_single`), which supplies the content.
2. A **block template** (`single-<type>`), which suppresses the theme's byline
   and post navigation.

Without the second, a post type falls through to the theme default and renders a
stray "Written by" byline and a "More posts" list.

### Non-public types need explicit access rights

`modification`, `dyno_run` and `season_standing` are non-public, since they are
only ever seen through a vehicle page:

```
public: 0   publicly_queryable: 0   has_archive: 0
exclude_from_search: 1   rest_enable: 0
show_ui: 1  show_in_menu: 1
```

Setting a pod non-public also disables Pods' **Dynamic Features** for it, because
the per-pod default is "enabled if the content type is public". The symptom is
that `[pods]` shortcodes render fully for an administrator and **completely
empty for anonymous visitors**.

The package ships *Dynamic Features* enabled on these three pods. If an install
still shows empty tables to visitors, the fix, per pod, is under
**Pods Admin → Edit Pod → Access Rights**:

- *Dynamic Features* → enable for this content type
- *Dynamic Features to Restrict* → untick **Restricted Display**

Both are required; the first alone is not enough.

> **Never test visibility while logged in as an administrator.** Admins can view
> non-public types, so the pages will look correct. Use a private window, or
> fetch with `credentials: 'omit'` and a cache-busting query string.

### Client-side enhancement

Several behaviours are scripts appended to the templates, each guarded by a
`window.__*` flag so that multiple copies bind only once:

| Behaviour | What it does |
|---|---|
| Lightbox | Gallery thumbnails and videos open in an overlay |
| Mods grid | Groups `.dr-mod` divs by category into a CSS multi-column masonry layout |
| `Title \| URL` parser | Renders one link per line from the Links and Videos fields |
| Bullet lists | Splits Partsbin and Wishlist on line breaks, preserving inner HTML |
| Tidy pass | Hides empty rows, empty columns and whole empty sections |
| Units | Appends `lbs`, `lb-ft`, `bhp` / `whp`, `°F`, `ft` to values that end in a digit |

The mods layout uses `column-width` rather than CSS grid, because grid leaves
ragged whitespace when the tallest card sets the row height.
`box-sizing:border-box` is required, or `width:100%` plus padding overflows the
column.

The unit pass only appends when the value ends in a digit, which is what stops it
doubling up on a field where the unit was typed by hand.

---

## Derived titles

Titles are generated from field values, never typed.

| Type | Title | Slug synced |
|---|---|---|
| vehicle | `year` + `make` + `model` | yes |
| modification | manufacturer + `mod_part` | no (non-public) |
| race_result | `result_date` as `Y-m-d H:i` + vehicle name. The post date stands in when `result_date` is empty, unreadable or the Pods empty date `0000-00-00`; when neither date is usable the title is just the vehicle name | yes |

Nickname is display-only: a `the_title` filter swaps it in for front-end output,
bailing on `is_admin()` and `REST_REQUEST` so the editor and admin list keep
showing the real title. Otherwise the block editor fights the sync.

If a part already starts with the manufacturer name, the manufacturer is dropped,
so "Flowmaster" + "Flowmaster Muffler" does not become
"Flowmaster Flowmaster Muffler".

> **`save_post` alone does not work.** Pods writes its field meta *after*
> `save_post` fires, so a handler hooked there reads stale values. The sync hooks
> `added_post_meta` / `updated_post_meta` for the watched field names and treats
> `save_post_<type>` only as a backstop. A static `$busy` flag guards the
> recursive `wp_update_post`.

WordPress writes the previous slug to `_wp_old_slug`, so old URLs 301-redirect
automatically.

### The empty-title problem

Pods renders its fields in **classic meta boxes**, which the block editor does
not monitor. On a new record with no typed title the editor reports
`isEditedPostEmpty() === true` and `isEditedPostSaveable() === false`, so the
Publish button does nothing and shows no error message, because this is an
editor state problem rather than a validation failure.

A small script, printed with `wp_print_inline_script_tag()`, mirrors the derived
name into the editor title as the relevant fields are typed:

```js
wp.data.dispatch( 'core/editor' ).editPost( { title: want } );
```

That sets the title *and* marks the post dirty. The server rewrites it with the
canonical value on save, so the mirrored value only needs to satisfy the editor.

---

## Track weather and density altitude

`result_temp` (°F) and `result_da` (ft) are filled from the weather at the
track at the time of the run.

The source is Open-Meteo, which needs no API key or account.

- Past dates: `archive-api.open-meteo.com/v1/archive`
- Within the last ~6 days (the archive lags about 5): `api.open-meteo.com/v1/forecast`
- Hourly: `temperature_2m, relative_humidity_2m, pressure_msl, dew_point_2m`
- `timezone=auto`, so returned timestamps are local to the track, which is how
  `result_date` is stored. No timezone conversion is performed, and none should be.

Each request covers the run's date **and the following day**, so a 23:4x run that
rounds up to the next hour still finds its slot. Responses are cached in a
transient for a month. The key is `garage_registry_wx_` plus the SHA-256 hash of
latitude, longitude and date, so a cache written before 1.0.9 (MD5 keys) is
simply fetched again.

### Calculation

1. Reduce `pressure_msl` to the **track's** elevation, not the model cell's:
   `P = P_msl · (1 − 0.0065h / 288.15)^5.25588`
2. Lapse-rate correct temperature and dew point for the difference between the
   model cell elevation and the track: `−0.0065 °C/m` and `−0.0018 °C/m`.
3. Humid air density, Buck equation for vapour pressure:
   `ρ = (P − Pv)/(287.058T) + Pv/(461.495T)`
4. `DA_km = 44.3308 − 42.2665 · ρ^0.234969`, then × 3280.84 for feet.

The result is humidity-corrected density altitude, the figure a trackside
weather station reports, not the dry-air approximation.

### Accuracy

Validated against 64 slips carrying measured readings from the original
printouts:

| | bias | mean abs error | median | 90th pct | worst |
|---|---|---|---|---|---|
| Temperature | −0.2 °F | 2.8 °F | 2.7 °F | 4.6 °F | 6.4 °F |
| Density altitude | +51 ft | 253 ft | 212 ft | 460 ft | 803 ft |

95% of temperatures land within 5 °F and 88% of density altitudes within 400 ft.
The largest misses cluster on one evening where temperature matched closely but
the recorded DA implies a much higher pressure than the reanalysis. That is most
likely a different altimeter setting on the venue's own weather station.

### Firing order

Because Pods writes meta after `save_post`, the plugin sidesteps the ordering
rather than fighting it:

```php
add_action( 'save_post_race_result', 'garage_registry_wx_queue', 100, 1 );
add_action( 'added_post_meta',   'garage_registry_wx_meta_touch', 10, 3 );
add_action( 'updated_post_meta', 'garage_registry_wx_meta_touch', 10, 3 );
```

The meta hooks queue the post when `result_track` or `result_date` is written;
the queue is resolved once per request on `shutdown`, by which point Pods has
finished. `wp_send_json` calls `die()`, but the `shutdown` action still fires, because
WordPress runs it from a PHP shutdown function.

Only blank readings are filled. A reading that is already there, whether the
temperature or the density altitude, is never rewritten when the timeslip is
edited, so a correction made by hand sticks. A reading whose lookup failed (no
coordinates yet, say) is tried again the next time the timeslip is saved. Values
written automatically are tagged `_garage_registry_wx_auto`.

An admin-only maintenance tool can fill timeslips in bulk
(`admin-post.php?action=garage_registry_wx&garage_registry_tool=fill`, a dry run
unless `garage_registry_go=1`, reached from The Garage > Maintenance with a
nonce; see [The admin tools](#the-admin-tools)), and it too writes only the
blank readings. Adding `garage_registry_all=1` makes it force the fill. It then
also picks up timeslips that have both readings but were not filled
automatically, and it rewrites both readings on every timeslip it fills,
including one that had only a single reading.

The two fields are hidden from the form rather than removed, so their values
still submit:

```php
echo '<style>tr.pods-form-ui-row-name-result-temp,'
   . 'tr.pods-form-ui-row-name-result-da{display:none !important;}</style>';
```

Pods wraps every field in `<tr class="… pods-form-ui-row-name-<field>">`, which
is the hook for hiding any field on any Pods form. Removing the input from the
DOM instead makes Pods save an empty value, so hide the field and do not delete
it.

`admin_head-post.php` does not fire for this; plain `admin_head` with a
`$typenow` check does.

---

## Vehicle illustrations

The plugin can generate an illustration for a vehicle that has no featured
image. The feature is off by default.

Only providers that expose a raster image-generation HTTP API are offered:

| Provider | Endpoint | Key |
|---|---|---|
| Pollinations | `image.pollinations.ai/prompt/…` | none |
| Google Gemini | `generativelanguage.googleapis.com/v1beta/models/{model}:generateContent` | `x-goog-api-key` |
| OpenAI | `api.openai.com/v1/images/generations` | `Authorization: Bearer` |

Model names are settings fields rather than constants, so a model rename needs no
code change. The image size setting (default `1536x1024`) is sent to OpenAI and
Pollinations; Gemini picks its own size.

The prompt is a setting too, with the placeholders `{year}`, `{make}`, `{model}`
and `{color}` (an empty colour becomes "its factory colour"). `{trim}` is retired,
because vehicles have no trim field; it is replaced with nothing, so a saved
prompt that still contains it renders cleanly.

The legacy Pollinations URL endpoint is keyless and returns image bytes directly;
the newer API documents authentication as required, which is why the older
URL-shaped endpoint is the no-signup option.

Pollinations responses are validated before use. They need HTTP 200, a
`content-type` beginning `image/` and at least 1 KB of body, otherwise an HTML
error page would be sideloaded as an image. An optional Pollinations token (for
a higher rate limit) can be saved but is not needed. Gemini and OpenAI replies
must be HTTP 200 and carry image data.

### Only real images are kept

Whatever a provider sends back is checked from its bytes before anything is
saved, because providers differ (PNG from one, JPEG from another) and a failing
one can answer with a page of text. `garage_registry_img_mime( $bytes )` runs
`getimagesizefromstring()` and returns `image/png`, `image/jpeg` or `image/webp`,
or an empty string for anything else: an error page, JSON, a GIF, a truncated
file, an empty reply, or a value that is not a string at all. A reply that fails
is turned into a `WP_Error` with the code `not_image` by
`garage_registry_img_not_image()`, and the message *The provider did not return a
PNG, JPEG or WebP image, so nothing was saved.*

The check runs twice. `garage_registry_img_call()` makes it right after the
provider answers, so a bad reply never reaches the preview or the transient that
holds it. `garage_registry_img_attach()` makes it again before
`wp_upload_bits()`, so no caller can write a file that is not an image. The file
extension (`png`, `jpg` or `webp`) and the attachment's MIME type both come from
the detected type; there is no `.png` fallback. The `wp-admin/includes/image.php`
and `file.php` files are loaded only after the upload has succeeded.

### Firing

On `save_post_vehicle` the plugin checks that generation is enabled, the status
is `publish`, there is no featured image and there is no
`_garage_registry_img_tried` flag. If all of those hold, it schedules
`wp_schedule_single_event( time() + 15, 'garage_registry_img_make', array( $id ) )`.

Deferring to cron does two jobs. The editor never waits on a slow API call, and
by the time the job runs Pods has finished writing the fields the prompt needs.
The `_garage_registry_img_tried` flag caps a failure at one call rather than one
per save.

An uploaded image is never replaced. `has_post_thumbnail()` is checked first,
and the only override is an explicit checkbox.

### Test, preview, keep

The test button generates an image, renders it inline as a data URI and offers to
save **that exact image**. The bytes are held in a transient, so "Keep this one"
does not reroll with a different seed. This is what makes the prompt box
practical to tune.

That works because generation is split into `garage_registry_img_call( $prompt )`
(provider routing) and `garage_registry_img_attach( $vid, $bytes, $prompt )` (sideload and
set), so test, keep and generate share one code path. `garage_registry_img_attach()` asks
`wp_insert_attachment()` to return a `WP_Error` on failure and passes it on, so a
failed insert is reported on the settings screen, or stored in `_garage_registry_img_error`
when the cron job ran it, rather than being treated as a success. The same goes for
a reply that is not an image (`not_image`, above): the test fails with that message,
nothing is held for "Keep this one", and no file is written.

---

## Appearance

The Garage → Appearance screen has four sections.

### Colours

Six variables control every garage panel: `--dr-red`, `--dr-bg`, `--dr-panel`,
`--dr-line`, `--dr-txt`, `--dr-dim`. The settings screen offers pickers, hex
inputs that stay in sync, four presets and a live preview.

The interesting part is specificity. The Pod Templates declare
`.dr-vehicle{--dr-red:…}` in a `<style>` tag **inside the body**, so an override
printed in `wp_head` at equal specificity loses on document order. The fix raises
specificity rather than fighting over position:

```css
:root:root { --dr-red: …; }
body [class^="dr-"], body [class*=" dr-"] { --dr-red: …; }
```

`(0,0,1,1)` beats `(0,0,1,0)` wherever it sits. The `:root:root` copy covers
markup outside those wrappers, such as breadcrumbs. The full palette is always
emitted so `var(--dr-*)` resolves everywhere. **Reset to defaults** restores the
shipped palette and switches the whole-site option off.

> Colour settings are only effective if the templates actually *use* the
> variables. An early version hardcoded the palette in about a third of the CSS
> rules, so the picker moved a variable that much of the stylesheet never
> consulted. Verify by looking at the rendered page, not by reading the computed
> value of the variable.

An optional setting maps the same six colours onto the theme's preset palette
(`--wp--preset--color--base`, `contrast`, `accent-1`…`accent-5`), so the header,
footer and background follow. Off by default; unticking hands control back.

### Match the reference site

This imports `data/look.json` (block templates, header and footer parts, the
navigation menu and global styles) for the active theme.

Navigation is imported first, because the header block references it by post ID;
the exported `"ref":N` is rewritten to whatever ID the import produced. Records
are matched by `post_name` **scoped to the `wp_theme` term**, so they update in
place rather than creating a duplicate the site editor then ignores.

Links are rewritten to the target domain and the footer credit uses the target
site name, via `{{HOME}}` and `{{SITENAME}}` tokens. Everything replaced is
backed up first and an Undo button appears.

Site title, tagline, logo, icon, permalinks, pages and posts are deliberately
untouched. A layout importer that renames someone's site is a bad neighbour.

### Content structure

**Update content structure** runs the structure update described under
[Install, upgrade and migration](#install-upgrade-and-migration) and refreshes
the display templates afterwards. The section also reports whether the installed
fields match the plugin version.

### Display templates

This re-applies the Pod Templates and the two plugin pages from the shipped
package.
It reports what changed and keeps a backup, with an Undo button. It is
idempotent: a second run reports everything already current.

---

## Edit screen behaviour

Every garage type is edited through the Pods form. The pod definitions set
`supports_editor: 0`, but that alone is not enough on a site that installed an
earlier version, so it is also enforced in code:

```php
add_action( 'init', 'garage_registry_drop_editor_support', 99 );
add_filter( 'use_block_editor_for_post_type', 'garage_registry_no_block_editor', 20, 2 );
```

Both are filterable via `garage_registry_use_pods_form`.

Redundant meta boxes are removed: the raw Custom Fields editor (which duplicates
the Pods groups and makes it easy to corrupt a record by hand), Discussion and
Trackbacks, and WordPress' own Manufacturers box (the Pods dropdown is the one
way to set it). The underlying support is left intact; only the boxes go. Each
box has its own filter (`garage_registry_hide_custom_fields`,
`garage_registry_hide_discussion`, `garage_registry_hide_manufacturer_box`).

> Meta boxes live in different contexts. Custom Fields and Discussion are
> `normal`; a non-hierarchical taxonomy box is `side`. Asking for all three
> contexts is more reliable than guessing.

Relationship dropdowns pointing at vehicles are relabelled with the nickname, or
the colour when there is no nickname, so two cars of the same year, make and
model can be told apart. Implemented through `pods_field_pick_data`,
`pods_field_pick_value_to_label` and `pods_field_pick_data_ajax_items`.

> The option that looks like it should do this, `pick_display`, **does not exist**
> in Pods 3.3.9, with zero matches in the entire plugin source. Checking took one
> command and avoided building on something imaginary.

---

## Install, upgrade and migration

### Activation

On activation the plugin imports the package, creates the Garage and Timeslips
pages, and makes sure the Pods settings the templates need are in place. If a
`vehicle` pod already exists, the import is **skipped entirely** rather than
overwriting anything, and a page is only created if its slug is free.

### Pods SQL clause setting

The Garage page needs `where="ownership_status.meta_value = 'owned'"`, which
requires dynamic-feature SQL clauses. Sites whose **first** Pods version predates
3.1 are grandfathered to `simple`; anything installed since defaults to `0`,
which blocks every `where`, `orderby`, `select` and `having` in a Pods shortcode:

```php
$allow_sql_clauses = pods_get_setting(
    'dynamic_features_allow_sql_clauses',
    version_compare( $first_pods_version, '3.1.0-a-1', '<' ) ? 'simple' : '0'
);
```

Activation sets `simple`, the narrowest level that works, only when the setting
is missing or `0`, and never downgrades a site that already allows `all`. It also
turns on Pods' dynamic features and their `display` feature when either is off.
The `pods_dynamic_features_allow_sql_clauses` transient must be cleared, or the
change does nothing until it expires. Because the change is security-relevant,
it is reported in a dismissible notice.

An `admin_init` healer gated by a version option runs the same check, so an
existing install repairs itself without a reactivation.

### The upgrade gap

An upgrade deliberately does not re-import the content structure. That guard is
correct, since it stops an upgrade trampling a site in use, but it means a
release that changes *fields* never reaches an existing install.

The same kind of failure happened three times before it was addressed
generally:

| Release | Shipped as data | Reached existing installs? |
|---|---|---|
| 1.0.2 | `supports_editor: 0` in the package | No, fixed later with a runtime filter |
| 1.0.4 | Corrected Pod Template CSS | No, fixed with an "Update display templates" button |
| 1.0.7 | New and changed fields | No, which is what prompted a general fix |

**Update content structure** is the deliberate opt-in.
`Pods_Migrate_Packages::import( $json, false )` matches pods, groups and fields
by name and sets the existing ID, so it updates in place. It adds what is
missing and corrects what changed, but it duplicates nothing and deletes
nothing. The `$replace = true` path sets `overwrite`, which does delete, and is
not used.

Because the importer never deletes, retired fields are listed explicitly in
`garage_registry_obsolete_fields()` and removed separately, and only after the
data that lived in them has moved. The sequencing falls out of hook order:

1. Button — import structure, refresh templates, record the version, reload.
2. `admin_init` @20 — migrate manufacturers, which needs the old text field
   still readable.
3. `admin_init` @30 — drop the obsolete fields, gated on the migration
   reporting `done`.

Taxonomies register on `init`, so a taxonomy created by the import does not exist
in the request that created it. The migration therefore runs on the next request,
which is why the notice asks for one reload.

An admin notice fires whenever `garage_registry_structure_version` does not match
the plugin version, on the vehicle and Garage settings screens and for
administrators only. A fresh install records the current version when its
structure is imported on activation, so the notice appears only after an upgrade.
If the import is skipped because a `vehicle` pod already exists, nothing is
recorded and the notice does appear, which is right: that structure did not come
from this plugin version.

### Data migrations

Migrations live in the plugin, not in throwaway scripts, so an existing install
receives them. They claim their option **before** doing the work, so a timeout
cannot leave them looping.

The manufacturer migration is the reference example. It turns free text into
taxonomy terms and carries the per-part manufacturer URL onto the term. It saves
through `pods_api()->save_pod_item()` so that Pods' own relationship storage is
populated, and it keeps the original text in `_mod_manufacturer_text`.

### The 1.2.0 prefix migration

Up to 1.1.x the plugin stored its data under a three letter prefix (`dsg_`).
WordPress.org asks for a distinctive prefix, so 1.2.0 renames everything the
plugin owns to `garage_registry_`: functions, options, post meta keys,
transients, the cron hook, nonce actions, the admin page slug and the query
arguments of the admin tools. `includes/prefix-migration.php` keeps the single
old to new map (`garage_registry_prefix_map()`, which the tests read too) and
moves an existing site's data across on the first request after the upgrade:

- the five options (`dsg_img_settings`, `dsg_look_colors`, `dsg_look_theme`,
  `dsg_look_backup`, `dsg_look_tpl_backup`) are copied to their new names, but
  only when the new name does not exist yet, and the old ones are deleted;
- the eight post meta keys (`_dsg_synced_nickname`, `_dsg_wx_auto`,
  `_dsg_wx_key` and the five `_dsg_img_*` keys) are renamed with one prepared
  `UPDATE` on `wp_postmeta` per key;
- the old weather and preview transients (`dsg_wx_*`, `dsg_img_preview_*`) are
  deleted and rebuild under the new prefix;
- events queued on the old `dsg_img_make` cron hook are moved to
  `garage_registry_img_make`, keeping their time and arguments.

It runs on `plugins_loaded` at priority 1, before the rest of the plugin reads
any of these values, and records `garage_registry_prefix_migrated` = 1 when it
is done, so it runs once per site and is safe to run twice. There are no
aliases for the old names: the admin tools now answer to the `admin-post.php`
actions `garage_registry_wx` and `garage_registry_retitle_media` (see
"The admin tools" below), and the Garage Look settings page slug is
`garage-registry-look`. The CSS class and data attribute that the horsepower unit
script adds to the edit form moved too (`garage-registry-hp-cell` and
`data-garage-registry-hp`), as did the footer class in the shipped
`data/look.json` layout. The only CSS prefix that did not change is `dr-`, which
belongs to the display templates and the colour variables.

### The admin tools

Two admin-only tools run from **The Garage > Maintenance** (`includes/maintenance.php`):
the weather fill for timeslips and the media re-title. Both are `admin_post_`
handlers, so they run only when a logged-in administrator opens
`wp-admin/admin-post.php?action=...`. Each handler checks `manage_options`, then
calls `check_admin_referer( 'garage_registry_tools' )`, and only then reads its
arguments, so a link without the nonce does nothing. The Maintenance page prints
the links with `wp_nonce_url()`; reload the page for fresh links when one expires.

| Action | Arguments (all optional unless noted) |
|---|---|
| `garage_registry_retitle_media` | `garage_registry_go=1` renames; without it, a dry run |
| `garage_registry_wx` | `garage_registry_tool` (required): `fill`, `compare` or `one`. `fill` takes `garage_registry_go=1` (without it, a dry run), `garage_registry_all=1` (force) and `garage_registry_limit` (default 40). `compare` takes `garage_registry_limit` (default 25) and `garage_registry_skip`. `one` takes `garage_registry_id`, a timeslip ID |

The tools answer with JSON. To run `compare` or `one`, or to change a limit, edit
the address of a link from the Maintenance page and keep its `_wpnonce` value.
The tool no longer raises PHP's time limit: `fill` and `compare` work in batches,
so run them again for the next batch. The timeslips are listed with `get_posts()`,
not a direct query.

The Vehicle Images settings form likewise uses `garage_registry_`-prefixed field
names (`garage_registry_provider`, `garage_registry_size`, `garage_registry_vehicle`
and so on); every one is read with `isset()`, unslashed and sanitized after the
`garage_registry_img_save` nonce check.

---

## Working with Pods — pitfalls

These were learned the hard way, listed roughly by how much time each one costs.

### Partial package imports are destructive

**A package import replaces a group's fields wholesale; it does not merge.**
Importing a package containing one field deleted the other seven in that group.
Importing one containing only `pfat_*` options deleted all 18 fields on the
vehicle pod.

Worse, deleting a relationship field definition **destroys the stored
relationships**. Plain meta survives, but relationships do not.

Always import the complete package, never a fragment.

### Use the Pods API for relationship fields

`wp_insert_post` + `update_post_meta` stores everything and renders **blank**,
because relationships also live in `podsrel`. Build the record through Pods:

```php
$pod = pods( 'race_result' );
$id  = $pod->add( $data );
```

The same applies to updates. Use `pods_api()->save_pod_item()` rather than
`wp_set_object_terms()` alone, which assigns the term but leaves the Pods
relationship empty. The symptom is a correct front end and an edit screen whose
dropdown shows nothing selected.

### Saving a pod can wipe file-field data

Saving a pod to change an unrelated label emptied a `gallery` field, dropping the
stored attachment IDs while every other field survived. The suspected trigger is
the *"You may need to repair this Pod"* notice: saving reconciles those fields,
and gallery values did not survive it.

Inventory galleries before any pod-level save. Prefer `pods_api()->save_field()`,
which touches one field and sidesteps the risk entirely.

### `save_field` and `save_pod` need the ID

With only `name`, Pods treats the call as a rename and throws *"Field … already
exists, you cannot rename"* or *"Pod … already exists"*. Pass `id` alongside
`pod` and `name`.

`'group' => 10` fails with *"Group (Slug: 10) not found"*, because `save_field` wants
the group **slug**, not its ID.

### Field order and grouping

The obvious guess is wrong:

- `post_parent` on a `_pods_field` post is the **pod** ID, not the group.
  Setting it to a group ID detaches the field from the pod.
- Group membership is post meta **`group`** = the group post ID.
- Order within the group is the post's **`menu_order`**.

A safe reorder is `update_post_meta( $fid, 'group', $gid )` plus
`wp_update_post( [ 'ID' => $fid, 'menu_order' => $w ] )`, then
`pods_api()->cache_flush_pods()`, which touches no field options at all.

### Magic tags are parsed before shortcodes run

`{@field}` placed directly inside a `[pods]` loop resolves against the *parent*
record and blanks out before the loop executes. Child fields must live in a
separate template referenced with `template="…"`. That is why row templates
exist.

Likewise, **shortcodes do not run inside a row template**. An `[if]` there makes
the whole row render as nothing, so use a data attribute plus a small script.

### Never put `&&` in a Pod Template

WordPress rewrites `&&` to `&#038;&#038;` on save, producing
`SyntaxError: Invalid or unexpected token` and silently killing the entire
script. The `<script>` is present in the page and never executes. Use nested
`if` statements; `||` is unaffected.

### Template saves can be scheduled, not published

Saving a Pod Template by POSTing to `wp-admin/post.php` can set `post_status` to
**`future`** when the site clock runs ahead of the form's date fields. A scheduled
template is invisible to Pods: `template="…"` resolves to nothing and every row
renders empty, which looks exactly like a query returning no results.

Send an explicit past date, then confirm `post_status` reads `publish` by
re-fetching the edit screen.

To diagnose a "query returns nothing" symptom, replace the row template with an
inline loop such as `[pods name="x" limit="3"]{@field}|[/pods]`. Pipes with empty
fields mean the query is fine and the template is at fault.

### Reserved query variables

`?vehicle=` silently serves the vehicle post instead of the page, because
`vehicle` is the post type's public query var. `?m=` is WordPress's date query
var and returns 404. Use an unreserved name such as `?car=` or `?cb=`.

### `wp_insert_post` unslashes for you

Passing `wp_unslash( $_POST['code'] )` strips slashes twice, destroying every
`\/`, `\s` and `\.` in a regex. Pass the slashed value and let `wp_insert_post`
do the single unslash.

`_pods_template` keeps post revisions, so a mangled template can be recovered
with `wp_get_post_revisions()`.

### Verify on the stored value, not the response

A template patch once reported success while the stored content was unchanged, so
always re-read after writing and assert on what is stored.

The same goes for caches. A change that "will not take effect" is often a save
that never happened, so confirm that the URL or a success notice changed, and
verify by re-fetching rather than reading the DOM you just typed into.

---

## Running the tests

The plugin has a PHPUnit unit-test suite in `tests/`. It runs without WordPress
or Pods: [Brain Monkey](https://brain-wp.github.io/BrainMonkey/) stands in for
the WordPress functions, and `tests/Stubs/` holds small test doubles for
`WP_Error` and the Pods package importer. The include files are loaded as they
are, so the tests exercise the real plugin code. The tools are development
dependencies only; the plugin itself has no Composer dependencies.

Run them in WSL (PHP 8.4 or newer and Composer), from the plugin folder:

```
composer install
composer test
```

`composer install` creates `vendor/`, which is not committed. The same two
commands run in the `PHPUnit` job of `.github/workflows/check.yml`, on PHP 8.4.

That workflow runs on every push to `master` and `dev`, on every pull request and
on manual runs. Besides PHPUnit it has a `Lint` job (PHP and JSON syntax, on PHP
8.4, 8.5 and 8.6), a `PHPStan` job (level 6, PHP 8.4, with the WordPress stubs)
and a SonarQube Cloud scan, which is skipped with a notice while the
`SONAR_TOKEN` secret is not set.

PHPStan reads `phpstan.neon.dist` and needs the WordPress stubs from a folder
outside the repository (`composer require php-stubs/wordpress-stubs` there, then
point `WP_STUBS` at it):

```
WP_STUBS=/path/to/stubs phpstan analyse --no-progress --memory-limit=1G
```

The plugin also passes the WordPress.org Plugin Check, and the few places where a
prefix or database rule is knowingly bypassed carry a `phpcs:ignore` comment that
says why.

What the suite covers, by test class:

| Class | Covers |
|---|---|
| `WeatherMathTest` | Station pressure and density altitude, checked against the ICAO standard atmosphere, an FAA rule of thumb and the moist-air density formula |
| `WeatherLookupTest` | Track coordinates and elevation, the Open-Meteo cache key, archive or forecast host, bad replies, rounding to the hour, the elevation correction, gaps and unusable dates |
| `WeatherFillTest` | `garage_registry_wx_fill()` fills blank Temp and Density Altitude only, unless forced |
| `TitlesTest` | Automatic titles and slugs for vehicles, modifications and timeslips, their fallbacks (including the post date for an empty or `0000-00-00` run date), the manufacturer lookup, the sync guards and the front-end nickname |
| `StructureTest` | The update-content-structure import and version record, the notice shown while the stored version differs, and removal of retired fields |
| `MediaTitlesTest` | The EXIF title filter and the admin-only re-title tool (capability and nonce checks; a dry run unless `garage_registry_go`) |
| `WeatherToolTest` | The weather maintenance tool: capability and nonce checks, the prefixed arguments, the dry run, `garage_registry_all`, the limit and skip, and listing through `get_posts()` |
| `MaintenancePageTest` | The Maintenance page: nonce links to both tools, hidden from non-admins, and its menu entry |
| `VehicleImageSettingsTest` | The Vehicle Images form: nonce required, prefixed field names, `isset()` guards, sanitizing, the provider whitelist and key handling |
| `VehiclePickerTest` | Nickname or colour suffixes on vehicle relationship labels |
| `ManufacturersMigrationTest` | The one-time move of free-text manufacturers onto the shared list |
| `PrefixMigrationTest` | The 1.2.0 prefix migration: options copied without overwriting, one meta `UPDATE` per key, old transients deleted, queued cron events moved, the guard option, and a second run doing nothing |
| `InstallActivationTest` | Activation records the structure version only when the import reports success |
| `VehicleImagePromptTest` | The image prompt template filled from a vehicle's meta |
| `VehicleImageBytesTest` | The image-type check: PNG, JPEG and WebP recognised from their bytes; an error page, JSON, a GIF, a bare PNG header, an empty or non-string reply refused; `garage_registry_img_attach()` writing no file for them and naming the file after the real type; a provider reply that is not an image becoming a `not_image` error |

The admin tools are named functions hooked on `admin_post_*` actions, so a test
calls one directly, stubbing `check_admin_referer()` and `wp_send_json_*()`
(the stand-ins throw `tests/Support/JsonSent.php`, because WordPress ends the
request there). `tests/Support/FakeWpdb.php` stands in for `$wpdb`: it fills the
placeholders like `prepare()` does, records every query and returns the row count
a test sets, which is how the prefix migration is checked without a database.

Add a test as a class in `tests/Unit/` extending `TestCase`, which sets Brain
Monkey up per test and provides in-memory post meta and options
(`$this->meta`, `$this->options`). Stub any other WordPress function a test
needs with `Brain\Monkey\Functions\when()` or `expect()`.

---

## Version history

| Version | Change |
|---|---|
| **1.0.0** | Initial package: ten content types, twenty display templates, two pages, derived titles, weather lookup, illustrations |
| **1.0.1** | Enable the Pods SQL-clause setting the Garage page needs, instead of failing with an embed error |
| **1.0.2** | Vehicle add/edit screen uses the same inline Pods form as every other type |
| **1.0.3** | Appearance screen: panel colours with presets and live preview; one-click import of the reference layout, with undo |
| **1.0.4** | Colour settings reach every panel, since a third of the CSS had the palette hardcoded. Garage types always use the Pods form regardless of install history. Optional whole-site palette. Button to pull in display template fixes |
| **1.0.5** | Hide the raw Custom Fields box on garage edit screens |
| **1.0.6** | Hide the Discussion and Trackbacks boxes as well |
| **1.0.7** | A modification can be fitted to several vehicles. Manufacturers become a shared list with a website per brand, migrated from free text. Vehicle dropdowns disambiguated by nickname or colour. Date Installed removed |
| **1.0.8** | **Update content structure** applies field changes to an existing install, refreshes templates, and warns when the installed structure is older than the plugin |
| **1.0.9** | Accessibility fixes: the Vehicle Images and Appearance settings tables are no longer marked layout-only, and the Vehicle Images dropdown has a label. Weather cache key uses SHA-256 instead of MD5 |
| **1.1.0** | Minimums raised to PHP 8.4 and WordPress 6.7. A fresh install no longer shows the structure-update notice. The weather lookup fills only blank readings, so a temperature or density altitude entered by hand is kept. The Image size help text names OpenAI and Pollinations, and the retired `{trim}` placeholder resolves to empty. PHPUnit test suite and CI job added |
| **1.1.1** | A timeslip with an empty, `0000-00-00` or unreadable run date is titled from its post date, or with just the vehicle name when neither date is usable. Generating a vehicle illustration reports a failed attachment insert instead of claiming success. PHPStan raised to level 6 and the PHPUnit suite widened to 174 tests |
| **1.2.0** | Every plugin-owned name moves from the `dsg_` prefix to `garage_registry_`, with a one-time migration of stored data (`includes/prefix-migration.php`). The media re-title and weather tools move to nonce-protected links on a new The Garage > Maintenance page, and the old typed addresses are gone. The plugin header declares `Requires Plugins: pods` and the plugin URI points to the GitHub repository. Request input is validated, unslashed and sanitized, the editor scripts use `wp_print_inline_script_tag()`, and the plugin passes the WordPress.org Plugin Check. The re-title tool names media after the uploaded original instead of the `-scaled` copy. The readme gains an External services section, and directory assets and screenshots are added. The PHPUnit suite widened to 216 tests |
| **1.2.1** | A reply from an image provider is kept only when its bytes are a real PNG, JPEG or WebP image (`garage_registry_img_mime()`, checked with `getimagesizefromstring()`). Anything else, such as an error page or JSON, becomes a `not_image` error and nothing is saved; the check runs in `garage_registry_img_call()` and again in `garage_registry_img_attach()` before the upload. The file extension comes from the real type, with no `.png` fallback. The PHPUnit suite widened to 238 tests |
| **1.2.2** | The plugin is renamed Dragonsys Garage Registry after the WordPress.org review, with the slug, text domain and zip folder `dragonsys-garage-registry`. The `garage_registry_` prefix, admin page addresses and stored data stay the same. The docs and the settings-screen text are reworded to read more naturally, and `.github/CONTRIBUTING.md` explains how to report bugs and request features. The PHPUnit suite stays at 238 tests |

### Notes on the 1.0.7 migration

Of the 171 modifications, 94 named a manufacturer (59 distinct names between them)
and the other 77 had none. A normalised comparison found no case variants and no prefix
near-duplicates, so the migration ran without a merge step. It moved 15 per-part
manufacturer URLs onto their terms.

`mod_installed` held `0000-00-00` on all 171 records, so no data was lost by
removing it.

Pods draws an **Add New** control for post-type relationships but not for
taxonomies, so the plugin supplies one: a button beside the dropdown, an AJAX
handler behind a nonce and a capability check, creating the term and selecting it
in place.

A taxonomy must stay **attached to the post type** for Pods to render a
relationship field pointing at it. Detaching it to avoid a duplicate meta box
makes the Pods field render nothing at all; remove the duplicate box with
`remove_meta_box` instead.
