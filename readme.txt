=== Dragonsys Garage Registry ===
Contributors: dragonsys
Tags: cars, garage, drag racing, pods, vehicles
Requires at least: 6.7
Tested up to: 7.2
Requires PHP: 8.4
Stable tag: 1.3.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A registry for car projects: vehicles, modifications, timeslips, dyno runs, tracks, clubs and race series.

== Description ==

Dragonsys Garage Registry turns a WordPress site into a project car log. It sets up eleven content
types with Pods and ships the front end templates that display them.

* Vehicles, with year, make, model, nickname, ownership status, drivetrain, photos and videos
* Modifications, grouped into categories and shown as a responsive grid on each vehicle
* Timeslips, with 60 ft, 1/8 and 1/4 mile increments, reaction time, lane and dial in
* Dyno runs, season standings, tracks, clubs, event types and race series

A few things happen in the background. Titles and slugs are generated from the fields, so you never name a record by hand. Temperature and density altitude are looked up from the track location and the time of the run. And a vehicle published without a photo can have an illustration generated for it.

== Requirements ==

The free Pods plugin (https://wordpress.org/plugins/pods/) must be installed and active.
On WordPress 6.5 and newer the plugin header lists Pods as a required plugin, so WordPress will not
activate Garage Registry until Pods is active. Everything else is self contained.

== Installation ==

1. Install and activate Pods.
2. Upload the plugin zip under Plugins > Add New > Upload Plugin.
3. Activate it. On activation the content types, fields and display templates are imported,
   and two pages are created: The Garage and Timeslips.
4. Settings > Permalinks > Save, to flush the URL rules.
5. Add a Timeslips link to your navigation menu if you want one; the plugin does not touch menus.

Nothing is imported if a vehicle pod already exists, so activating this on a site that
already has a garage will not overwrite anything.

== Optional: vehicle illustrations ==

Go to The Garage > Vehicle Images, pick a provider and tick the enable box.

* Pollinations is free and needs no account or API key. The quality is lower and each image takes a few seconds, but it is the place to start.
* Google Gemini or OpenAI give better results. They need an API key and cost a few cents per image at your provider's rates.

Keys are stored in the options table and are never displayed again after saving.
Use the Test button to check that a provider works, and to preview the result,
without saving anything. Generation is off by default.

== Weather lookup ==

The lookup uses Open-Meteo, which needs no key and no account. A track needs its Coordinates
filled in for the lookup to run, and its Elevation for the density altitude to be right
(a blank elevation is read as sea level). Only blank readings are filled in: once a
timeslip has its temperature and density altitude, they are never rewritten when you
edit it.

== Maintenance tools ==

The Garage > Maintenance page (administrators only) holds links to two tools for existing content:
re-title the media library from the file names, and fill the blank temperature and density altitude
readings on timeslips. Each has a dry run that changes nothing and shows what it would do. The links
carry a one-time security token, so reload the page if one says it has expired.

== Pods settings ==

The plugin does not change any of Pods' own settings, and it works with the Pods dynamic features turned off.

The vehicle lists on the Garage page, the list of timeslips, and the tables on each vehicle, track, club and race series page all come from the plugin's own shortcode, [garage_registry_list]. It picks one of a fixed set of lists by name, so nothing typed into a post or page can reach the database, and it needs neither the [pods] shortcode nor SQL clauses.

Earlier versions switched on Pods' dynamic features and its Allow SQL clauses setting when the plugin was activated. If your site still has them on, you can turn them off again under Pods Admin > Settings > Dynamic Features, because nothing here depends on them any more.

== External services ==

This plugin talks to outside services in two places. Both are optional or can be avoided, and nothing is sent until the trigger described below happens. No visitor data is ever sent: only the records you enter in the admin.

= Open-Meteo (track weather) =

This service looks up the temperature, humidity, dew point and pressure at a track at the time of a run, so a timeslip can be given its temperature and density altitude.

* What is sent: the track's latitude and longitude (from its Coordinates field) and the date of the run, as a one day range (the run day and the next). The hour of the run and the track elevation are not sent; they are applied on your own site after the answer comes back. Your site's address is visible to the service the way any web request is. No API key or account is used.
* When: only when a timeslip that has a track with coordinates and a date is saved, or when its track or date changes, and only if the temperature or density altitude is blank. An administrator can also run the weather maintenance tools, which do the same lookup for existing timeslips. Answers are cached on your site for a month. Nothing is sent if the track has no coordinates.
* Endpoints: https://api.open-meteo.com/v1/forecast for recent days and https://archive-api.open-meteo.com/v1/archive for older dates.
* Open-Meteo terms and privacy: https://open-meteo.com/en/terms (the privacy section is on the same page, https://open-meteo.com/en/terms#privacy)

= Vehicle illustrations (optional, off by default) =

These providers generate an illustration for a vehicle. Nothing is sent until you tick the enable box under The Garage > Vehicle Images and choose a provider, and only the provider you choose is contacted.

* What is sent, for every provider: the image prompt. This is the prompt template you set on the Vehicle Images page, filled in with that vehicle's year, make, model and colour. Nothing else about the vehicle, and no personal data, is included.
* When: automatically, a few seconds after a vehicle is published with no featured image (once per vehicle, and only while the feature is enabled); when you press "Generate for this vehicle" or "Test only (nothing saved)" on the Vehicle Images page; and for each vehicle queued with "Queue all of them".

Pollinations (free, no key, no account)

* Sent: the prompt, the model name, the image width and height, a random seed, and a token only if you saved one. The prompt is part of the request address (https://image.pollinations.ai/prompt/...).
* Terms: https://pollinations.ai/terms
* Privacy: https://pollinations.ai/privacy

OpenAI (needs your API key)

* Sent: the prompt, the model name, the image size and your API key (as the authorisation header) to https://api.openai.com/v1/images/generations. If OpenAI answers with a link to the image instead of the image itself, the plugin downloads the picture from that link.
* Terms: https://openai.com/policies/terms-of-use
* Privacy: https://openai.com/policies/privacy-policy

Google Gemini (needs your API key)

* Sent: the prompt, the model name and your API key (as a request header) to https://generativelanguage.googleapis.com/. The image size setting is not sent.
* Terms: https://aistudio.google.com/docs/terms
* Privacy: https://policies.google.com/privacy

The keys are the ones you saved yourself, and they are stored in your own site's options table. Using a provider is subject to that provider's terms, rates and acceptable use rules.

== Screenshots ==

1. The garage front page: a card for every vehicle, with its nickname, year, make, model and drivetrain.
2. A vehicle page opens with its photo or generated illustration.
3. Modifications on a vehicle page, grouped by category.
4. Best timeslips, parts bin and wish list on a vehicle page.
5. A timeslip with the temperature and density altitude looked up from the weather service.
6. Settings for generated vehicle illustrations (The Garage > Vehicle Images).
7. Colours for the garage panels, with presets and a preview (The Garage > Appearance).

== Changelog ==

= 1.3.0 (2026-12-26) =
* Added: a [garage_registry_list] shortcode that prints the garage's lists (your vehicles, the timeslips, the mods on a car and so on). It picks one of thirteen fixed lists by name and takes an optional record id and display template. The display templates and the Garage and Timeslips pages use it in place of Pods' [pods] shortcode, so the garage no longer needs Pods' dynamic features or its SQL clauses setting, and it works with both turned off.
* Changed: the plugin no longer changes any Pods settings. Activation used to switch on dynamic features and Allow SQL clauses, check them again on every update, and show a notice about it; all of that is gone. If an older version switched them on for you, you can turn them off under Pods Admin > Settings > Dynamic Features.
* Changed: on the first admin page load after updating, the Garage and Timeslips pages swap their old [pods] shortcodes for the new one. Only the exact text the plugin wrote is replaced, so a page you have edited keeps your changes.
* Changed: the scripts and styles that were printed inline now live in files under assets/ and load only where they are needed. The garage stylesheet and script load on garage pages only, and the admin files load on the screens that use them.
* Changed: Undo on the Appearance screen now also removes the template parts and templates that the layout import or the template refresh added, instead of leaving them behind.
* Changed: a fresh install no longer runs the clean-ups written for older sites. A retired field is dropped only when nothing in it is left to move, and the plugin looks again once a day if something still is.
* Security: a vehicle's nickname is escaped where it replaces the title, the Open-Meteo reply is cut down to the values the lookup uses before it is cached, and an unused WordPress admin include was removed.
* Development: the PHPUnit suite has grown to 349 tests.
* After updating, press "Update content structure" on The Garage > Appearance. It refreshes the display templates too, and until you do, the vehicle, track, club and race series pages keep their old templates and the old [pods] shortcodes in them.

= 1.2.2 (2026-12-23) =
* Changed: the plugin is now called Dragonsys Garage Registry, and its slug and text domain are dragonsys-garage-registry, after the WordPress.org review asked for a more distinctive name. The zip unpacks into a dragonsys-garage-registry folder, so WordPress installs it as a separate plugin: deactivate the old Garage Registry before you activate this one. Your content, pages and settings stay where they are, and the internal garage_registry_ names do not change.
* Changed: the docs and the text on the settings screens have been reworded to read more naturally, with no change to any label or setting.
* Added: a contributing guide on GitHub that explains how to report a bug, request a feature or send a pull request.
* After updating, the "Update content structure" notice appears as it does after any update. This release only rewords the descriptions of the content types, so pressing it is optional.

= 1.2.1 (2026-12-17) =
* Fixed: a reply from an image provider is kept only when it really is a PNG, JPEG or WebP image, checked from the data itself. Anything else, such as an error page, is reported as a failed generation and nothing is saved to the Media Library. Before, it was saved as a broken .png file.
* Development: the PHPUnit suite has grown to 238 tests.

= 1.2.0 (2026-12-17) =
* Changed: every name the plugin owns moved from the short `dsg_` prefix to `garage_registry_`: functions, options, post meta, transients, the image cron hook, admin page addresses, query arguments, form fields and CSS classes. A one-time migration moves your saved settings, vehicle and timeslip meta, cached weather and queued image jobs on the first page load after updating. Back up your database before updating.
* Changed: the media re-title tool and the weather tools now run from links on a new The Garage > Maintenance page, each with a capability check and a security token. The old typed addresses (`?dsg_retitle_media=` and `?dsg_wx=`) no longer work.
* Changed: the plugin header now declares Pods as a required plugin, so WordPress 6.5 and newer will not activate Garage Registry until Pods is active. "Visit plugin site" now points to the GitHub repository.
* Added: an External services section in this readme (Open-Meteo, OpenAI, Google Gemini and Pollinations), directory tags, screenshots, and a generated directory icon and banner.
* Fixed: the media re-title tool no longer adds "-scaled" to the titles of large photos. It uses the name of the file you uploaded.
* Security: all request input is now validated, unslashed and sanitized, the editor's inline scripts are printed with wp_print_inline_script_tag(), and the plugin passes the WordPress.org Plugin Check.
* Development: the PHPUnit suite has grown to 216 tests, and PHPStan checks the code at level 6. Neither is part of the plugin zip.
* After updating, the "Update content structure" notice appears as it does after any update. Nothing in this release changes the content structure (the fields and display templates), so pressing it is optional.

= 1.1.1 (2026-12-17) =
* Fixed: a timeslip with an empty date no longer gets the nonsense date -0001-11-30 in its title and address. The title uses the date the record was created instead, or just the vehicle name when neither date can be read.
* Fixed: generating a vehicle illustration now reports a failure to add the image to the media library, instead of reporting success.
* Development: PHPStan now checks the code at level 6, and the PHPUnit suite has grown to 174 tests. Neither is part of the plugin zip.
* After updating, the "Update content structure" notice appears as it does after any update. Nothing in this release changes the content structure, so pressing it is optional.

= 1.1.0 (2026-12-14) =
* Changed: the minimums are now PHP 8.4 and WordPress 6.7.
* Fixed: a fresh install no longer shows the "Update content structure" notice straight after activation.
* Fixed: the weather lookup fills only the readings that are blank. A temperature or density altitude you typed yourself is no longer overwritten. The admin bulk tool overwrites them only when run with all=1.
* Fixed: the help text for Image size on the Vehicle Images screen now says it applies to OpenAI and Pollinations. Gemini picks its own size.
* Fixed: the retired {trim} placeholder in a saved image prompt is now replaced with nothing instead of showing up in the prompt.
* Development: a PHPUnit test suite, run by the checks on every push and pull request. It is not part of the plugin zip.

= 1.0.9 =
* Fixed: the settings tables on the Vehicle Images and Appearance screens were marked as layout-only, which hid their row headings from screen readers.
* Fixed: the Vehicle dropdown on the Vehicle Images screen now has a label.
* Changed: the weather cache uses a SHA-256 key instead of MD5. Weather already cached is fetched once more the next time a timeslip needs it.

= 1.0.8 =
* New: Update content structure. An upgrade never re-imported the fields, so structural changes in 1.0.7 could not reach a site that was already running. This applies them, refreshes the display templates, and warns you when your fields are older than the plugin.

= 1.0.7 =
* A modification can now be fitted to more than one vehicle.
* Manufacturers are a shared list with a dropdown and an Add New button, and each one holds its own website, set once instead of per part.
* Existing free-text manufacturers are migrated automatically on first admin page load after upgrading.
* Vehicle dropdowns show the nickname, or the colour, so two cars of the same year, make and model can be told apart.
* Removed the Date Installed field.

= 1.0.6 =
* The Custom Fields and Discussion boxes are now hidden on the garage edit screens. The Pods groups already cover the first, and a spec sheet does not need comments.

= 1.0.5 =
* The raw Custom Fields box is now hidden on the garage edit screens, since the Pods groups already cover it.

= 1.0.4 =
* Colour settings now reach every panel. Some templates had colours written in literally instead of using the variables.
* Garage types always use the Pods form, even on sites that installed an earlier version.
* Optional: use the garage colours for the whole site, not just the panels.
* New button to pull in display template fixes on an existing install.

= 1.0.3 =
* New Garage Appearance screen: change the panel colours, or apply the reference site layout in one click (with an undo).

= 1.0.2 =
* Vehicle add/edit screen now uses the same inline form as every other type.

= 1.0.1 =
* Enable the Pods setting the Garage page needs, instead of failing with an error.

= 1.0.0 =
* First release.

== Upgrade Notice ==

= 1.3.0 =
After updating, press Update content structure on The Garage > Appearance so the display templates pick up the new shortcode. The plugin no longer changes any Pods settings, so the Allow SQL clauses and dynamic features options that older versions switched on can be turned back off.

= 1.2.2 =
The plugin is now Dragonsys Garage Registry in a new dragonsys-garage-registry folder. Deactivate the old Garage Registry first, then activate this one. Your content and settings carry over as they are, and the Update content structure notice that follows is optional.

= 1.2.1 =
Bug-fix release with the same requirements as 1.2.0. If you are coming from 1.1.x or earlier, back up your database first: see the 1.2.0 notice.

= 1.2.0 =
Back up your database first: the first page load after updating renames the plugin's stored data (the dsg_ prefix becomes garage_registry_). The media and weather tools moved to The Garage > Maintenance. Same requirements as 1.1.0 (PHP 8.4, WordPress 6.7).

= 1.1.1 =
Bug-fix release with the same requirements as 1.1.0.

= 1.1.0 =
Requires PHP 8.4 and WordPress 6.7 or newer. Check your host before updating.
