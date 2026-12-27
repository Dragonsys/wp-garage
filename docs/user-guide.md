# Using Your Garage Site

This guide walks you through everything, click by click. You don't need to know
anything about websites. If you can fill in a form, you can do all of this.

Two things make it easier. Cars, parts and timeslips name themselves, so leave
the title box at the top of those forms empty and the name gets built from
whatever you fill in below it (tracks, clubs and dyno runs are the exception,
and those take a name you type). And nothing is lost if you get something
wrong, because you can always go back and edit it.

---

## Finding your way around

Log in at your site address followed by `/wp-admin`.

Down the left-hand side is a dark menu, and everything you need sits under one
entry, **The Garage**. Click it and a list slides out underneath:

| Click this | To do this |
|---|---|
| **All Vehicles** | See your cars, or click one to edit it |
| **Add New Vehicle** | Add a car |
| **All Modifications** | Parts you've fitted |
| **All Timeslips** | Your runs at the track |
| **All Tracks** | The tracks you visit |
| **Manufacturers** | The list of brands you buy parts from |
| **Categories** | The groups your parts get sorted into |
| **All Dyno Runs** | Dyno results |
| **All Season Standings** | Championship placings |
| **All Clubs** | Clubs a run can be linked to |
| **All Event Types** | The kinds of event you enter |
| **All Race Series** | The series and championships you race in |
| **Vehicle Images** | Have a picture generated for a car you have no photo of |
| **Appearance** | Colours and layout |
| **Maintenance** | Tidy up older photo titles, and fill in the weather on older runs |

Blue buttons save. The main one, on the right near the top, says **Publish**
the first time and **Update** every time after that.

---

## Do these three things first

Doing them in this order saves work later.

### 1. Add the tracks you race at

Timeslips need a track to point at, so add your tracks before you add any runs.
The steps are under "Add a track" further down.

### 2. Add your parts categories

Categories are the boxes your parts get grouped into on the car's page, such as
Engine, Suspension and Brakes. A new site starts with none, so add the ones you
need.

1. Click **The Garage**, then **Categories**.
2. Type a name in the **Name** box on the left.
3. Click **Add New Category**.

Ignore every other box on that screen.

### 3. Add your first car

The next section covers it.

---

## Add a car

1. Click **The Garage**, then **Add New Vehicle**.
2. **Leave the big box at the top empty.** It says *Add title*, and you can skip
   it because the title writes itself.
3. Fill in the boxes in the **Vehicle Identity** section.
   - **Year**, **Make** and **Model** become the car's name, like
     `2002 Pontiac Firebird Trans Am`.
   - **Nickname** is optional. Type `Dark Phoenix` and that's what shows on the
     site instead; leave it empty and you just get the year, make and model.
   - **Ownership Status** is a dropdown, and it decides which section of your
     garage page the car appears in. *Currently Owned* puts it under Current
     Vehicles, *Previously Owned* or *Sold* put it under Previous Vehicles, and
     anything else lands under Other Vehicles.
   - **Color**, **VIN** and **Tagline** are optional.
   - For **Curb Weight**, type **just the number**, like `3450`, with no "lbs".
     The site adds that for you.
   - **Overview** is for anything you want to say about the car.
4. Scroll down to the **Powertrain** section and fill in **Engine Type**,
   **Engine Detail**, **Drivetrain Type**, **Transmission Type**,
   **Transmission Detail**, **Fuel Type** and **Final Drive Ratio**.
   - For **Horsepower** and **Torque**, again type **just the number**.
   - **Horsepower Type** is the dropdown beside it. Pick **Advertised (bhp)**
     for the factory figure, or **Measured (whp)** if it came off a dyno.
5. Scroll down to **Partsbin, Wishlist & Photos**. **Partsbin** is for parts you
   have on a shelf and **Wishlist** is for parts you want. **Put one item per
   line**, and each box shows up as a bullet list.
6. On the right-hand side, find the **Featured Image** box and click
   **Set featured image**. This is the main photo of the car. Pick one you've
   already uploaded, or drag one in from your computer.
7. Click the blue **Publish** button.

Your car is now on the site. If you change the model later, the title and the
web address change to match, and the old address still works, so nothing breaks.

### Adding links and videos to a car

**Links** and **Videos** are in that same **Partsbin, Wishlist & Photos**
section, and both boxes work the same way. Put **one per line**, with the name
first, then a straight bar `|`, then the address:

```
Instagram | https://www.instagram.com/darkphoenix_dfw/
Build thread | https://ls1tech.com/forums/example
```

On the site, only the name shows, and it's clickable. The address stays hidden.

For **Videos**, paste a YouTube link, or a video you've uploaded yourself. You
get a thumbnail that plays in a pop-up when someone clicks it.

### Adding a photo gallery

**Photos** is the last box in that section. Add as many as you like and they
appear as a grid on the car's page, where clicking one enlarges it.

---

## Add a part you've fitted

1. Click **The Garage**, then **All Modifications**, then the **Add New** button
   at the top.
2. **Leave the title box empty** again.
3. In **Vehicle**, start typing the car's name and pick it from the list that
   appears. A part can go on more than one car, so pick a second one, and a
   third, and it'll show on all their pages. The list shows the nickname or
   colour after the name, so two cars of the same year and model are still easy
   to tell apart.
4. In **Part**, say what it is, like `Line Lock` or `Cat-Back Exhaust`.
5. In **Manufacturer**, click the dropdown and pick the brand. If it isn't in
   the list, click **Add New** next to it, type the name and press OK, and it's
   added and selected straight away.
6. **Part Number**, **Cost** and **Notes** are optional.
7. **Part Link** is optional too. Paste the product page address and the part
   name becomes a clickable link on the site.
8. On the right, tick a **Category** so the part gets grouped properly. Leave
   the other boxes alone.
9. Click **Publish**.

The part's name writes itself as the manufacturer plus the part, so `SLP` and
`Line Lock` become **SLP Line Lock**.

### Recording a manufacturer's website

Do this once per brand and every part from that brand links to it.

1. Click **The Garage**, then **Manufacturers**.
2. Click the brand's name.
3. Paste the address into the **Website** box.
4. Click **Update**.

---

## Add a track

Do this before adding runs at that track.

1. Click **The Garage**, then **All Tracks**, then **Add New**.
2. Type the track's name in the title box at the top.
3. Put the street address in **Location**.
4. **Coordinates** matter, because that's how the site looks up the weather.
   Open Google Maps, find the track and **right-click** on it. The first thing
   in the menu that pops up is a pair of numbers like `32.328635, -96.717883`.
   Click them to copy, then paste them into the **Coordinates** box exactly as
   copied.
5. **Elevation (ft)** is how high the track sits above sea level. Type **just
   the number**, like `515`, and if you don't know it, search for the track's
   name plus "elevation".
6. For **Track Length**, pick 1/8 Mile, 1/4 Mile, or Other. That decides which
   columns show on the track's page. If you pick Other, a **Track Length
   (Other)** box appears so you can describe the layout.
7. **Status**, **Radio Station**, **Website**, **Facebook**, **Notes** and
   **Photos** are all optional.
8. Click **Publish**.

If you skip the coordinates, runs at this track won't get their weather filled
in. If you skip the elevation, the density altitude is worked out as if the
track were at sea level, so it will be off.

---

## Log a run at the track

1. Click **The Garage**, then **All Timeslips**, then **Add New**.
2. Pick the car in **Vehicle** and the track in **Track**.
3. Set the **Date** **and the time of day**. The time matters, because it's used
   to look up the weather for that exact run.
4. Type in whatever your slip shows. The boxes are named to match it:
   **Reaction Time (RT)**, **Sixty Foot**, **330 Foot**, **1/8 ET**,
   **1/8 MPH**, **1000 Foot**, **1/4 ET**, **1/4 MPH**, **Lane** and **Dial In**.
   **Leave blank anything you don't have**, since empty boxes are hidden on the
   site.
5. If you like, fill in **Win/Lose**, **Event Type**, **Race Series**, **Club**,
   **Event**, **Class** and **Notes**, and add an **Image** of the slip itself.
6. Click **Publish**.

You won't find boxes for Temperature or Density Altitude, and that's on
purpose. When you publish, the site looks up what the weather was at that track
at that time and fills them in for you, and you can reload the run to see them.
They are only filled in while they're blank, so once a run has its numbers,
editing the run later leaves them alone. If the track had no coordinates when
you published, add them and save the run again.

### Where your runs appear

On the car's page you'll see just your three best, each labelled: best 60 ft,
best 1/8 mile and best 1/4 mile. Click **View all** to see every run for that
car. The track's page shows every run at that track, and the Timeslips page
shows everything, with a dropdown to filter it to one car.

---

## Add a dyno run or a season result

Both work the same way as the others.

For a dyno run, go to The Garage → **All Dyno Runs** → Add New. You can enter
the date, shop, horsepower, torque and notes, and attach a photo of the sheet.

For a season result, go to The Garage → **All Season Standings** → Add New. Fill
in the series, class, season, points and where you finished.

---

## Change the colours

1. Click **The Garage**, then **Appearance**.
2. At the top is **Colours**, and there are six of them.
3. The quickest way is to click the **Start from a preset** dropdown and pick
   one, and the boxes fill in for you. You can also click any coloured square
   to pick your own, or type a code like `#e01b24` in the box next to it.
4. Watch the **Preview** underneath. It updates as you go, before you save.
5. **Nothing is saved until you click the blue Save colours button.**

To go back to how it started, click **Reset to defaults**.

### Making the whole site match

By default the colours only change the car information panels, not the header
and background. Tick **Use these colours for the whole site**, then Save, and
the header, footer, background and links follow along too. Untick it to hand
control back.

---

## Get a picture generated for a car with no photos

1. Click **The Garage**, then **Vehicle Images**.
2. Under **Provider**, pick **Pollinations**. It's free and needs no sign-up.
3. Tick **Generate on publish when no featured image is set**, then click
   **Save Settings**.

From then on, any car you add without a photo gets a picture generated for it
automatically.

If you'd like to try one first without committing, pick a car from the dropdown
and click **Test only (nothing saved)**. The picture appears on the page, and
nothing has been saved yet. Click **Keep this one** if you like it, or **Try
again** for a different one.

A photo you uploaded yourself is never replaced unless you explicitly tick the
box to replace it.

---

## Show a list on a page of your own

The Garage and Timeslips pages are built from a shortcode called
`[garage_registry_list]`, and you can use it on any page or post you write
yourself. Add a **Shortcode** block (or an HTML block) and type, for example:

```
[garage_registry_list list="vehicles_owned"]
```

That prints a card for every car you currently own. The `list` part says which
list you want, and these four need nothing else:

| List | What it shows |
|---|---|
| `vehicles_owned` | Cars you own now |
| `vehicles_previous` | Cars marked Previously Owned or Sold |
| `vehicles_other` | Wanted, sponsor and other cars |
| `timeslips_all` | Every timeslip, newest first |

The other lists belong to one record, such as the best runs or the parts on one
car, and the car, track or club pages already use them for you. If you do want
one on your own page, add `id` with the record's number, which shows in the
address bar as `post=123` when you edit it. The full set is in the
[technical reference](technical-reference.md#the-list-shortcode).

---

## After the plugin gets updated

When you update Garage Registry, a yellow notice appears asking you to do this.
It takes two clicks.

1. Click **The Garage**, then **Appearance**.
2. Find **Content structure** and click **Update content structure**.
3. **Reload the page** once when it's finished.

That's all. It's safe to click even when nothing has changed, and it never
deletes anything you've entered. If you skip it, new features won't appear and
the forms will look the same as they did before the update.

If you're updating to 1.3.0 from an earlier version, this step matters a little
more than usual, because it also brings in the new display templates that use
the `[garage_registry_list]` shortcode. The Garage and Timeslips pages switch
over by themselves the first time you open any admin page, and a page you've
edited by hand keeps your changes. The plugin also no longer touches any Pods
settings, so if an older version switched on Pods' dynamic features or *Allow
SQL clauses* for you, you can turn them off again under **Pods Admin →
Settings → Dynamic Features**.

If you're updating from 1.1.x to 1.2.0, the first page you open after the update
renames the plugin's stored settings and data in the background. Take a backup
of the database before you update, and you won't need to do anything else.

---

## Tidy up older records

These two jobs are only for content that was on the site before the plugin did
the work for you. You can skip them on a new site.

1. Click **The Garage**, then **Maintenance**.
2. Under **Media library titles**, click **Dry run** first. A new tab opens and
   lists what would be renamed, and nothing is changed. If it looks right, go
   back and click **Re-title the media**.
3. Under **Timeslip weather**, click **Dry run** first in the same way, then
   **Fill the blanks**. It does 40 runs at a time, so click it again for the next
   batch. It only fills in readings that are blank.

The links on that page only work for an administrator, and each one carries a
one-time security token. If a link says it has expired, reload the Maintenance
page and use the fresh link.

---

## Things the site does for you

You don't need to do any of this yourself. Titles write themselves from the
boxes you fill in, so if one looks wrong, fix the box it came from rather than
the title. The weather is looked up for every new run. Any box you leave blank
is simply hidden on the site, so a half-filled car still looks tidy. Old web
addresses keep working when you rename something. Photo names get tidied up
when you upload them, and photos uploaded earlier can be tidied from **The
Garage → Maintenance** (see above).

---

## If something doesn't look right

**A car isn't showing up.** Check that its Ownership Status is filled in.

**A part isn't in the right box.** Check that you ticked a Category. Parts with
no category go into a box called *Other*.

**No weather on a new run.** The track is probably missing its coordinates. Open
the track and fill them in, then open the run and click **Update**.

**A generated picture didn't save, and the message says *The provider did not
return a PNG, JPEG or WebP image*.** The picture service answered with something
that isn't a picture, such as an error page, usually because it was busy or
refused the request. Nothing was saved, and the car is left as it was. Wait a
minute and click **Test only (nothing saved)** or **Generate for this vehicle**
again, and check your key and model name if it keeps happening.

**The form looks the same after an update.** You need to click *Update content
structure*, as described above.

**A change isn't showing on the site.** It's probably a saved copy of the page.
Wait a minute and reload, or click **LiteSpeed Cache** in the left menu, then
**Toolbox**, then **Purge All**.

**Something's gone properly wrong.** Nothing you do on these forms can break the
site. Undo it by editing the record again, or move it to the bin from the list
screen.
