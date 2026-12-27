# Dragonsys Garage Registry — Features & Installation

A WordPress plugin that turns a site into a project-car log: vehicles, the parts
you've bolted to them, every timeslip, dyno runs, tracks, clubs and race series.

**Download:** https://github.com/Dragonsys/wp-garage/releases/latest/download/dragonsys-garage-registry.zip
(the latest release; every version is listed under
[Releases](https://github.com/Dragonsys/wp-garage/releases))

---

## What you get

### Eleven content types
| Type | Holds |
|---|---|
| **Vehicle** | Year, make, model, nickname, tagline, ownership status, colour, VIN, curb weight, engine, drivetrain, transmission, gearing, horsepower + type, torque, fuel, overview, partsbin, wishlist, links, videos, photo gallery |
| **Modification** | Part, manufacturer (from a shared list), part number, cost, notes, part link, category, and one or more vehicles |
| **Manufacturer** | A reusable name plus its website, shared by every part from that company |
| **Timeslip** | Date/time, vehicle, track, RT, 60 ft, 330 ft, 1/8 ET & MPH, 1000 ft, 1/4 ET & MPH, lane, dial-in, temp, density altitude, win/lose, event type, series, club, event, class, notes, image |
| **Dyno Run** | Vehicle, date, shop, HP, torque, notes, dyno sheet image |
| **Season Standing** | Vehicle, series, class, season, points, overall place, notes |
| **Track** | Location, coordinates, elevation, track length, radio station, status, website, Facebook, notes, photos |
| **Club**, **Event Type**, **Race Series** | Supporting records a timeslip can reference |
| **Mod Categories** | Taxonomy: Engine, Transmission, Suspension, Brakes and so on |

### Automatic bookkeeping
Titles and slugs write themselves. Vehicles become `2002 Pontiac Firebird Trans
Am`, modifications `SLP Line Lock` and timeslips `2020-05-09 21:45 Dark Phoenix`,
and a vehicle's nickname is what shows on the front end.

Weather is looked up for you. Temperature and density altitude are pulled from
the track's coordinates and the time of the run, for free and without a key.

Media titles come from the filename rather than whatever the camera wrote into
the EXIF title field. Photos uploaded earlier can be re-titled in one go from
**The Garage → Maintenance**. A vehicle published without a photo can also have
an illustration generated for it, if you turn that on.

The edit screens show just the fields. Garage records use the Pods form rather
than the post editor, so there's no block editor, no Custom Fields box and no
Discussion panel to scroll past.

### Display
- A **Garage page** grouping vehicles into Current, Previous and Other
- **Vehicle pages** with a spec table, a responsive mods grid by category, the
  three best timeslips, dyno runs, season standings, overview, partsbin, wishlist,
  links, videos and a photo lightbox
- A **Timeslips page** listing every run with a per-vehicle filter
- **Track pages** whose columns follow the track length, so 1/8 mile tracks show
  1/8 figures and 1/4 mile tracks show 1/4

Empty fields and whole empty sections hide themselves everywhere.

---

## Installing

### 1. Install Pods first
Plugins → Add New → search **Pods - Custom Content Types and Fields** → Install →
Activate. It's free. Garage Registry does nothing without it, and if you install
them the other way round the content structure won't import. On WordPress 6.5 and newer the plugin header also lists Pods as a required plugin, so WordPress will not activate Garage Registry until Pods is active.

### 2. Install Dragonsys Garage Registry
Plugins → Add New → **Upload Plugin** → choose `dragonsys-garage-registry.zip` → Install →
Activate.

On activation it imports eleven content types with all their fields and twenty
display templates, and creates two pages: **The Garage** and **Timeslips**.

If a `vehicle` pod already exists, it skips the import entirely rather than
overwriting anything, and pages are only created if their slug is free.

Activation leaves Pods' own settings alone. The lists on those pages come from
the plugin's `[garage_registry_list]` shortcode, which works with the Pods
dynamic features and the *Allow SQL clauses* setting switched off.

### 3. Flush permalinks
Settings → Permalinks → **Save Changes**. You don't need to change anything.
Saving rebuilds the URL rules so `/vehicle/…`, `/track/…` and `/timeslip/…`
resolve.

### 4. Add menu links
Appearance → Editor → Navigation, or Appearance → Menus on a classic theme. The
plugin deliberately doesn't touch your menus, so it's worth adding these two:

- The Garage → `/garage/`
- Timeslips → `/timeslips/`

You can skip this step if you plan to use the one-click layout below, because it
brings its own menu.

### 5. Check it's visible to visitors
Open a vehicle page in a private window. The mods and timeslip tables should
look the same as they do when you're logged in. If they come up empty only when
logged out, go to **Pods Admin → Edit Pod → Advanced → Access Rights** for that
pod, set *Dynamic Features* to enabled and untick *Restricted Display*. Both are
needed. The import already sets this on the modification, dyno run and season
standing pods, so you should only meet it on a site that was set up some other
way.

---

## Making it look like the reference site

Everything above gets you the *data*: the same content types, the same tables and
the same behaviour. The site *chrome* around it (header, footer, menu, page
widths, colours) comes from your theme, not from the plugin, so a fresh install
will look like whatever theme you're running.

If you want it to look the same, the plugin ships a copy of the reference site's
layout and can apply it for you.

### 1. Switch to the same theme
Appearance → Themes → **Twenty Twenty-Five** → Activate. It ships with
WordPress, so it's almost certainly already there.

You can skip this and use any block theme, and the import still works, but the
result won't be an exact match and the Appearance screen will warn you.

### 2. Apply the layout
**The Garage → Appearance → Match the reference site → Apply the Garage look.**

That imports, for your active theme:

- **11 block templates**: the page template, single templates for vehicles,
  timeslips, tracks, clubs, event types and race series, and archive templates
  for tracks, clubs, event types and race series
- **2 template parts**: header and footer
- **1 navigation menu**: The Garage, Timeslips, Tracks, Event Types, Clubs
- **Global Styles**: the theme's colour and button settings

Links are rewritten to point at your domain, and the footer credit uses your own
site name, so nothing points back at the site it came from.

Tick **Also make the Garage page the site front page** if you want `/` to show
the vehicle list rather than your blog posts.

### 3. If you don't like it
Everything the importer replaced is saved first, and an **Undo** button appears
next to the Apply button showing when the backup was taken. One click puts it
all back.

The importer overwrites templates with the same name, so a header you'd edited
yourself will be replaced. That's what the undo is for, but if you've done a lot
of design work, export it or take a screenshot first.

### What it deliberately doesn't touch
Your site title, tagline, logo, site icon, permalink structure, pages, posts and
any other content are left alone. Only templates, template parts, the menu and
Global Styles change.

### Doing it by hand instead
If you'd rather not overwrite anything, you can get the same result manually:
Appearance → Editor → Templates, and build a template for each content type with
a Post Title, a Featured Image and a Content block. The Pod Templates the plugin
installs do all the actual layout work, so the block template only needs to
output the content.

---

## Changing the colours

There are two separate colour systems, and it's worth knowing which one you're
reaching for.

### The garage panels
The specs table, the mods grid, the timeslip tables and the Best-run labels are
styled by the plugin, not the theme. Six colours at
**The Garage → Appearance → Colours** control them:

| Setting | Variable | Default | Used for |
|---|---|---|---|
| Accent | `--dr-red` | `#e01b24` | Section headings, links, *Best 1/4 ET* labels |
| Section background | `--dr-bg` | `#141416` | The area behind each section |
| Panel and table background | `--dr-panel` | `#1c1c20` | Table rows, mod category boxes |
| Borders and rules | `--dr-line` | `#2e2e34` | Every border and divider |
| Main text | `--dr-txt` | `#e8e8ea` | Values, body copy |
| Secondary text | `--dr-dim` | `#9a9aa2` | Units, track names, captions |

Pick a colour with the swatch or type a hex code, and the two stay in sync. The
preview below updates live before you save. Four presets are included (Garage
dark, Garage light, Midnight blue, British racing green), and choosing one just
fills the boxes: nothing is saved until you press **Save colours**.

**Reset to defaults** puts every box back to the shipped dark palette and
unticks *Use these colours for the whole site*.

If you're going for a light theme, remember to change *all six*. Leaving the
text at `#e8e8ea` on a white panel is the usual mistake.

### The rest of the site
Header, footer, page background, fonts and buttons are normally the theme's job:
**Appearance → Editor → Styles**.

If you'd rather not set the same palette twice, tick **Use these colours for the
whole site** underneath the colour boxes. The six garage colours are then mapped
onto the theme's own palette (background, text, links and accents), so the
header, footer and page background follow along.

While that's ticked it overrides whatever is set in Appearance → Editor →
Styles. Untick it to hand control back to the theme; nothing is permanently
changed either way.

Leave it unticked if you want the two kept independent, for instance a light site
with dark garage panels.

### Going further
If six colours isn't enough, every element carries a `dr-` class
(`.dr-specs`, `.dr-modgroup`, `.dr-best`, `.dr-slips`, `.dr-vid` and so on), so
Appearance → Editor → Styles → Additional CSS can target anything. The garage's
styles load from `assets/css/garage.css`, and only on pages that show garage
content. If you want to override one of the six colour variables, prefix your
selector with `body`, because the plugin applies your chosen colours with a
`body`-prefixed rule and an unprefixed one loses to it.

---

## Updating from an earlier version

Upgrading replaces the plugin's code, but it deliberately does **not** re-import
the content structure, which is what stops an upgrade trampling a site you've
been using. The trade-off is that changes to the *fields* and the *display
templates* don't arrive on their own.

So after updating, go to **The Garage → Appearance** and press:

1. **Update content structure** to bring your fields into line with this
   version, adding what's new and correcting what changed. It also refreshes the
   display templates for you. Reload the page once afterwards so any data
   migration can finish.
2. **Update display templates**, but only on its own, if you skipped step 1
   because you've hand-edited a Pod Template and want to keep your version.

The plugin puts a notice on the Garage screens after an update to remind you.
Both are safe to run when nothing has changed, and neither deletes your content:
the structure update only adds and corrects fields, and retired fields are
removed only after whatever they held has been moved somewhere else.

A fresh install needs none of this, because it gets everything on activation.

> **Coming from 1.2.2 or earlier?** Version 1.3.0 replaces the `[pods]`
> shortcodes in the display templates and on the two plugin pages with the
> plugin's own `[garage_registry_list]` shortcode. The first time an
> administrator opens any admin page after updating, the Garage and Timeslips
> pages are switched over by themselves. Only the exact shortcodes the plugin
> wrote are replaced, so a page you've edited keeps your changes. The vehicle,
> track, club and race series pages need **Update content structure** (or
> **Update display templates**) to pick up the refreshed templates, so press one
> of them, as described above.
>
> The plugin also no longer changes any Pods settings. Older versions switched
> on Pods' dynamic features and *Allow SQL clauses* when they were activated,
> and the Garage page needed them. It doesn't now, so if you'd rather have them
> off, turn them off under **Pods Admin → Settings → Dynamic Features**.

> **Coming from 1.2.1 or earlier?** From 1.2.2 the plugin is called Dragonsys
> Garage Registry and lives in a `dragonsys-garage-registry` folder instead of
> `garage-registry`. Because the folder changed, WordPress sees the new zip as a
> separate plugin rather than an update. Deactivate the old Garage Registry
> first, then upload and activate the new one, and delete the old one once
> you're happy. Your vehicles, timeslips, pages and settings all live in the
> database, so nothing is lost, and activating again won't import anything twice.
> The yellow *Update content structure* notice will show up afterwards, as it does
> after any update. This release only rewords the descriptions of the content
> types, so pressing it is optional.

> **Coming from 1.1.x or earlier?** Version 1.2.0 renames everything the plugin
> stores from the old `dsg_` prefix to `garage_registry_`: its saved colour and
> image settings, the hidden values on vehicles and timeslips, cached weather and
> any illustration still queued. This happens by itself on the first page load
> after the update, once, and it leaves the records themselves and your photos as they are.
> Back up the database before updating anyway. The weather and media tools you
> may have run by typing an address (`?dsg_wx=` and `?dsg_retitle_media=`) no
> longer answer to it; they are links on **The Garage → Maintenance** now.

> **Coming from 1.0.6 or earlier?** After you press *Update content structure*
> and reload, every manufacturer you'd typed by hand is turned into an entry on
> the shared list, and the manufacturer link on each part is moved onto the
> manufacturer itself. It runs once, silently, and keeps the original text on
> each part in case you want to check the mapping.

---

## Requirements

| | |
|---|---|
| **Required** | Pods (free, wordpress.org) |
| WordPress | 6.7 or newer |
| PHP | 8.4 or newer |
| Outbound HTTP | Needed for the weather lookup and image generation |
| Nothing else | No page builder, no theme dependency |

**Code Snippets is not required.** The PHP that used to live in snippets is
bundled in the plugin's `includes/` folder. Verified: no plugin file references
Code Snippets, and the origin site currently runs with all five of its former
garage snippets switched off.

Requires WordPress 6.7 or newer, tested up to 7.2, with Pods 3.3.9.1 on the default
Twenty Twenty-Five theme. PHP 8.4 is the minimum: the automated checks lint the
code on PHP 8.4, 8.5 and 8.6 and run the PHPUnit test suite on 8.4.

---

## Optional: vehicle illustrations

**The Garage → Vehicle Images.** Off by default.

| Provider | Key | Cost |
|---|---|---|
| **Pollinations** | none | free |
| Google Gemini | yes | per image |
| OpenAI | yes | per image |

The two paid providers need an **API account with billing enabled**. That is not
the same as a ChatGPT Plus or Gemini Advanced subscription: consumer plans do not
include API access, and buying one won't make these work.

Start with Pollinations. Pick it, tick **Generate on publish**, save, and there's
nothing else to configure.

Keys are stored in the database and never shown again once saved.

Only a real PNG, JPEG or WebP picture is kept. If a provider answers with
anything else (an error page, say), nothing is saved. The Test and Generate
buttons on the Vehicle Images screen then show *The provider did not return a PNG, JPEG or WebP image, so nothing
was saved.*

---

## First things to set up

1. **Add your tracks before your timeslips.** A track needs its *Coordinates*
   (`32.3286, -96.7179`) filled in, or the weather lookup has nothing to work
   from, and its *Elevation* (`515 ft`), or the density altitude is worked out
   as if the track were at sea level.
2. **Add mod categories** to suit your car, either in Pods Admin or under
   The Garage → Categories.
3. **Add a vehicle**, then its modifications and timeslips.

---

## If something goes wrong

**"Dragonsys Garage Registry needs the free Pods plugin".** Install Pods, then deactivate
and reactivate Dragonsys Garage Registry so the import runs.

**Import failed notice.** You can paste the bundled `data/garage-package.json` in
by hand at Pods Admin → Migrate → Packages → Import.

**404 on vehicle pages.** Flush permalinks (step 3).

**Empty tables when logged out.** Check Access Rights (step 5).

**"Pods Embed Error: WHERE contains SQL that is not allowed" on the Garage page.**
From 1.3.0 the pages use the plugin's own `[garage_registry_list]` shortcode,
which needs no SQL clauses, so this error means a page still has one of the old
`[pods]` shortcodes in it. Open any wp-admin page as an administrator and the
plugin swaps the ones it wrote. If you had edited the page, so the old text no
longer matches exactly, replace each `[pods]` line by hand with the matching list
from the [technical reference](technical-reference.md#the-list-shortcode), for
example `[garage_registry_list list="vehicles_owned"]`, or press **Update display
templates** to put the shipped page back.

**No weather on new timeslips.** Check that the track has coordinates and that
your host allows outbound HTTP. Once that is fixed, open the timeslip and click
Update. Only blank readings are filled in, so nothing already there is changed.
For many timeslips at once, use **The Garage → Maintenance → Timeslip weather**.

---

## What isn't included

Your content. The plugin ships the structure and the behaviour, with no vehicles,
timeslips, photos or API keys. Every install starts empty.
