# Contributing to Garage Registry

Thanks for taking the time to help. Most help comes as an issue, either a bug
report or an idea for something new. This page explains how to write one that can
be acted on quickly.

## Before you open an issue

1. **Update first.** Check that you're on the latest release (Plugins screen, or
   the [releases page](https://github.com/Dragonsys/wp-garage/releases)). The bug
   may already be fixed.
2. **Search the existing issues**, open and closed. If someone has already
   reported it, add a comment with your details or a 👍 reaction instead of
   opening a duplicate.
3. **Read the docs.** The [user guide](../docs/user-guide.md) has an
   "If something doesn't look right" section, and the
   [install guide](../docs/install.md) covers setup.
4. **After an upgrade, update the content structure.** Upgrades leave your Pods
   setup alone on purpose. Go to **The Garage → Appearance** and press **Update
   content structure**, then reload the page once. Many problems after an upgrade
   are fixed by this step.

## Security problems: don't open an issue

If you've found a security vulnerability, **please don't report it in a public
issue.** Use the repository's **Security** tab and choose **Report a
vulnerability**. The report stays private between you and me until a fix is
out.

## Reporting a bug

Use a short title that says what goes wrong, for example *"Timeslip title shows
the wrong date after editing"* rather than *"Timeslips broken"*.

Include:

- **Versions:** Garage Registry, Pods, WordPress and PHP. You'll find PHP and
  WordPress under **Tools → Site Health → Info**.
- **Theme:** the theme you use, and whether the problem also happens with a
  default theme such as Twenty Twenty-Five.
- **Steps to reproduce:** a numbered list starting from a known screen, for
  example *1. Go to The Garage → Timeslips → Add New. 2. Pick a vehicle and a
  track. 3. Save.*
- **What you expected** to happen.
- **What actually happened,** including any error message word for word.
- **Screenshots** if the problem is visible. Paste them straight into the issue.
- **Errors from the log,** if there are any. Turn on `WP_DEBUG` and
  `WP_DEBUG_LOG` in `wp-config.php`, repeat the steps, and copy the lines that
  mention `garage-registry` from `wp-content/debug.log`.
- **How often it happens:** every time, sometimes, or once.

Remove anything private before you post. **Never paste an API key** (Gemini,
OpenAI or any other), a password, or your `wp-config.php` database settings.

For problems with vehicle illustrations, say which image provider you use
(Pollinations, Gemini or OpenAI). Also say whether **Test only (nothing saved)** on
**The Garage → Vehicle Images** shows the same problem.

For weather problems, include the track's name and coordinates and the date and
time of the run.

## Requesting a feature

A good feature request explains the problem before the solution. Include:

- **What you're trying to do:** the job you want done, for example *"I want to
  compare my 60-foot times across two seasons"*.
- **What gets in the way today:** what you do now instead, and why it falls
  short.
- **Your idea:** how you picture it working. Rough sketches or screenshots of
  similar features elsewhere help.
- **Who it helps:** just your site, or anyone who logs a car? Drag racers,
  road-course drivers, car clubs, show cars?
- **Alternatives** you've considered.

Please keep one idea per issue, so each can be discussed and tracked on its
own.

Garage Registry is free and maintained in my spare time. A request isn't a
promise that it will be built, but a clear one has a much better chance.

## Questions

If you're not sure whether something is a bug, or you just want to know how
something works, open an issue and start the title with **"Question:"**.

## Pull requests

Code contributions are welcome. To keep them easy to review:

1. **Open an issue first** for anything bigger than a typo, so we can agree on
   the approach before you put time in.
2. **Branch from `dev`**, not `master`. `master` only holds releases. Name the
   branch `fix/…`, `feature/…` or `docs/…`.
3. **One change per pull request,** and say `Closes #<issue number>` in the
   description.
4. **Run the checks.** You need PHP 8.4 or newer and Composer:

   ```bash
   composer install
   composer test
   ```

   The automated checks also lint the code on newer PHP versions, run PHPStan
   and run a SonarQube Cloud scan. All of them must pass before a merge. See
   [Running the tests](../docs/technical-reference.md#running-the-tests).
5. **Follow the existing style:** WordPress coding standards, the
   `garage_registry_` prefix on functions, options and hooks, and escaped
   output.
6. **Add or update tests** for changed behaviour, and update the docs if what
   users see changes.

By contributing, you agree that your work is licensed under the plugin's
license, GPLv2 or later.
