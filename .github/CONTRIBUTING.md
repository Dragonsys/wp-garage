# Contributing to Dragonsys Garage Registry

Thanks for taking the time to help. Most help comes as an issue, either a bug
report or an idea for something new. This page explains how to write one that I
can act on quickly.

## Before you open an issue

Start by checking that you're on the latest release, either on the Plugins screen
or on the [releases page](https://github.com/Dragonsys/wp-garage/releases). The
bug may already be fixed.

Then search the existing issues, open and closed. If someone has already reported
it, add a comment with your details or a thumbs-up reaction instead of opening a
duplicate.

The docs are worth a look too. The [user guide](../docs/user-guide.md) has an
"If something doesn't look right" section, and the
[install guide](../docs/install.md) covers setup.

If the trouble started after an upgrade, update the content structure. Upgrades
leave your Pods setup alone on purpose, so go to **The Garage → Appearance**,
press **Update content structure**, and reload the page once. That step fixes
many problems after an upgrade.

## Security problems: don't open an issue

If you've found a security vulnerability, please don't report it in a public
issue. Use the repository's **Security** tab and choose **Report a
vulnerability**. The report stays private between you and me until a fix is
out.

## Reporting a bug

Give the issue a short title that says what goes wrong, for example *"Timeslip
title shows the wrong date after editing"* rather than *"Timeslips broken"*.

In the description, tell me which versions you're running (Garage Registry,
Pods, WordPress and PHP). You'll find PHP and WordPress under **Tools → Site
Health → Info**. Name your theme as well, and say whether the problem also
happens with a default theme such as Twenty Twenty-Five.

Then walk me through the problem. List the steps to reproduce it, starting from a
known screen, for example *1. Go to The Garage → Timeslips → Add New. 2. Pick a
vehicle and a track. 3. Save.* Say what you expected to happen and what happened
instead, quoting any error message word for word, and mention whether it happens
every time, sometimes, or only once.

Screenshots help when the problem is visible, and you can paste them straight
into the issue. If there's an error in the log, turn on `WP_DEBUG` and
`WP_DEBUG_LOG` in `wp-config.php`, repeat the steps, and copy the lines that
mention `garage-registry` from `wp-content/debug.log`.

Remove anything private before you post. Never paste an API key (Gemini, OpenAI
or any other), a password, or your `wp-config.php` database settings.

For problems with vehicle illustrations, say which image provider you use
(Pollinations, Gemini or OpenAI). Also say whether **Test only (nothing saved)** on
**The Garage → Vehicle Images** shows the same problem.

For weather problems, include the track's name and coordinates and the date and
time of the run.

## Requesting a feature

A good feature request explains the problem before the solution. Start with what
you're trying to do, for example *"I want to compare my 60-foot times across two
seasons"*, and what gets in the way today: what you do now instead, and why it
falls short.

After that, describe how you picture it working. Rough sketches or screenshots of
similar features elsewhere help. It's also useful to know who it would help, whether
that's just your site or anyone who logs a car, such as drag racers, road-course
drivers, car clubs or show cars. If you've considered other ways to solve it,
mention those too.

Please keep one idea per issue, so each can be discussed and tracked on its
own.

Garage Registry is free and maintained in my spare time. A request isn't a
promise that it will be built, but a clear one has a much better chance.

## Questions

If you're not sure whether something is a bug, or you just want to know how
something works, open an issue and start the title with **"Question:"**.

## Pull requests

Code contributions are welcome. To keep them easy to review:

1. Open an issue first for anything bigger than a typo, so we can agree on the
   approach before you put time in.
2. Branch from `dev`, not `master`, because `master` only holds releases. Name
   the branch `fix/…`, `feature/…` or `docs/…`.
3. Keep to one change per pull request, and say `Closes #<issue number>` in the
   description.
4. Run the checks. You need PHP 8.4 or newer and Composer:

   ```bash
   composer install
   composer test
   ```

   The automated checks also lint the code on newer PHP versions, run PHPStan
   and run a SonarQube Cloud scan. All of them must pass before a merge. See
   [Running the tests](../docs/technical-reference.md#running-the-tests).
5. Follow the existing style: WordPress coding standards, the `garage_registry_`
   prefix on functions, options and hooks, and escaped output.
6. Add or update tests for changed behaviour, and update the docs if what users
   see changes.

By contributing, you agree that your work is licensed under the plugin's
license, GPLv2 or later.
