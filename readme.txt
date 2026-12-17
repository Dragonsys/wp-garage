=== Garage Registry ===
Contributors: dragonsys
Tags: cars, garage, drag racing, pods, vehicles
Requires at least: 6.7
Tested up to: 7.2
Requires PHP: 8.4
Stable tag: 1.1.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A registry for car projects: vehicles, modifications, timeslips, dyno runs, tracks, clubs and race series.

== Description ==

Garage Registry turns a WordPress site into a project car log. It sets up eleven content
types with Pods and ships the front end templates that display them.

* Vehicles, with year, make, model, nickname, ownership status, drivetrain, photos and videos
* Modifications, grouped into categories and shown as a responsive grid on each vehicle
* Timeslips, with 60 ft, 1/8 and 1/4 mile increments, reaction time, lane and dial in
* Dyno runs, season standings, tracks, clubs, event types and race series

Three conveniences run in the background:

* Titles and slugs are generated from the fields, so you never name a record by hand
* Temperature and density altitude are looked up from the track location and the time of the run
* A vehicle published without a photo can have an illustration generated for it

== Requirements ==

The free Pods plugin (https://wordpress.org/plugins/pods/) must be installed and active.
Everything else is self contained.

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

The Garage > Vehicle Images. Pick a provider and tick the enable box.

* Pollinations - free, no account and no API key. Lower quality, a few seconds per
  image. Start here.
* Google Gemini or OpenAI - better results, needs an API key and costs a few cents
  per image at your provider's rates.

Keys are stored in the options table and are never displayed again after saving.
Use the Test button to check a provider works, and preview the result, without
saving anything. Generation is off by default.

== Weather lookup ==

Uses Open-Meteo, which needs no key and no account. A track needs its Coordinates
filled in for the lookup to run, and its Elevation for the density altitude to be right
(a blank elevation is read as sea level). Only blank readings are filled in: once a
timeslip has its temperature and density altitude they are never rewritten when you
edit it.

== Pods settings this needs ==

The Garage page queries your vehicles with SQL clauses in a Pods shortcode.
Pods blocks that by default on anything installed since Pods 3.1, which shows as:

  Pods Embed Error: WHERE contains SQL that is not allowed.

On activation this plugin turns on the narrowest setting that works:
Pods Admin > Settings > Dynamic Features > Allow SQL clauses = Simple.
It only does this when the setting is off, tells you in an admin notice, and
you can change it back at any time. Sites that had Pods before 3.1 already
have it and are left alone.

To set it by hand instead: Pods Admin > Settings > Dynamic Features.

== External services ==

This plugin talks to outside services in two places. Both are optional or can be avoided, and nothing is sent until the trigger described below happens. No visitor data is ever sent: only the records you enter in the admin.

= Open-Meteo (track weather) =

Used to look up the temperature, humidity and pressure at a track at the time of a run, so a timeslip can be given its temperature and density altitude.

* What is sent: the track's latitude and longitude (from its Coordinates field) and the date of the run, as a one day range (the run day and the next). The hour of the run and the track elevation are not sent; they are applied on your own site after the answer comes back. Your site's address is visible to the service the way any web request is. No API key or account is used.
* When: only when a timeslip that has a track with coordinates and a date is saved, or when its track or date changes, and only if the temperature or density altitude is blank. An administrator can also run the weather maintenance tools, which do the same lookup for existing timeslips. Answers are cached on your site for a month. Nothing is sent if the track has no coordinates.
* Endpoints: https://api.open-meteo.com/v1/forecast for recent days and https://archive-api.open-meteo.com/v1/archive for older dates.
* Open-Meteo terms and privacy: https://open-meteo.com/en/terms (the privacy section is on the same page, https://open-meteo.com/en/terms#privacy)

= Vehicle illustrations (optional, off by default) =

Used to generate an illustration for a vehicle. Nothing is sent until you tick the enable box under The Garage > Vehicle Images and choose a provider. Only the provider you choose is contacted.

* What is sent, for every provider: the image prompt. This is the prompt template you set on the Vehicle Images page, filled in with that vehicle's year, make, model and colour. Nothing else about the vehicle, and no personal data, is included.
* When: automatically, a few seconds after a vehicle is published with no featured image (once per vehicle, and only while the feature is enabled); when you use the Generate, Test or Generate all missing buttons on the Vehicle Images page.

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

The keys are the ones you saved yourself and are stored in your own site's options table. Using a provider is subject to that provider's terms, rates and acceptable use rules.

== Screenshots ==

1. The garage front page: a card for every vehicle, with its nickname, year, make, model and drivetrain.
2. A vehicle page opens with its photo or generated illustration.
3. Modifications on a vehicle page, grouped by category.
4. Best timeslips, parts bin and wish list on a vehicle page.
5. A timeslip with the temperature and density altitude looked up from the weather service.
6. Settings for generated vehicle illustrations (The Garage > Vehicle Images).
7. Colours for the garage panels, with presets and a preview (The Garage > Appearance).

== Changelog ==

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
* Manufacturers are a shared list with a dropdown and an Add New button, and each one holds its own website - set once instead of per part.
* Existing free-text manufacturers are migrated automatically on first admin page load after upgrading.
* Vehicle dropdowns show the nickname, or the colour, so two cars of the same year, make and model can be told apart.
* Removed the Date Installed field.

= 1.0.6 =
* Hide the Custom Fields and Discussion boxes on the garage edit screens - the Pods groups already cover the first, and a spec sheet does not need comments.

= 1.0.5 =
* Hide the raw Custom Fields box on the garage edit screens - the Pods groups already cover it.

= 1.0.4 =
* Colour settings now reach every panel - some templates had colours written in literally instead of using the variables.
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

= 1.1.1 =
Bug-fix release with the same requirements as 1.1.0.

= 1.1.0 =
Requires PHP 8.4 and WordPress 6.7 or newer. Check your host before updating.
