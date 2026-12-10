# Dogwood Utility

The home for one website's custom code. Every Dogwood site gets its own copy.

The Dogwood theme is identical on every site and is replaced on every update, so
nothing site-specific can live in it. It lives here instead.

## Where things go

| You want to add | Put it in |
|---|---|
| PHP for this site | `functions/custom-functions.php`, or a new `.php` file in `functions/` |
| CSS for this site | `css/custom.css` |

That is the whole plugin. You should not need to touch `dogwood-utility.php`.

## Adding PHP

1. Open `functions/custom-functions.php` and add your code below the marked line.
   For anything longer than a few lines, add a new file in `functions/` instead,
   named for what it does (`gravity-forms-tweaks.php`). Every `.php` file in that
   folder loads automatically, in alphabetical order.
2. Start each new file the same way `custom-functions.php` starts: `<?php`, then
   the `ABSPATH` check.
3. To switch a file off without deleting it, put an underscore at the front of
   its name (`_gravity-forms-tweaks.php`).

Code here runs at the same moment a theme's `functions.php` runs, so snippets
written for `functions.php` work unchanged. Two things to know:

- Hooks that fire before the theme loads (`plugins_loaded`, `muplugins_loaded`)
  have already passed by then. Use `after_setup_theme` or `init` instead.
- Files are loaded from inside a function. A variable set at the top level of a
  file is not global unless you write `global $my_variable;` above it.

## Adding CSS

Put it in `css/custom.css`. The plugin loads that file on the front end straight
after the theme's stylesheet, and skips it while it is empty. Browsers get the new
version as soon as the file changes. Page caches (WP Rocket, LiteSpeed) still need
their usual purge.

## Installing on a site

Plugins > Add New > Upload Plugin, choose `dogwood-utility.zip`, then Activate.

## Moving a site off the old theme (4.6.0 and earlier)

Old sites keep their custom code in the child theme's `functions.php`, below the
line "ADD YOUR CUSTOM CODES BELOW THIS LINE", and sometimes in `style.css`.
Installing theme 5.0.0 replaces both files, so move the code first.

Compare the site's `functions.php` with the stock 4.6.0 file. Anything that is not
in the stock file is that site's code.

1. Install Dogwood Utility but **do not activate it yet**.
2. Copy the site's own PHP into `functions/custom-functions.php`. Do not copy the
   stock theme functions (anything named `dogwood_...` that is also in the stock
   file).
3. Copy any site CSS from the theme's `style.css` (below the header comment) into
   `css/custom.css`.
4. Install theme 5.0.0.
5. Activate Dogwood Utility straight away, then check the site.

Why that order: if the plugin is active while the old theme still holds the same
functions, PHP sees each function twice and stops with a fatal error. Doing steps
4 and 5 back to back keeps the gap to a few seconds.

## If something breaks

A mistake in this plugin's code can take the site down, the same as a mistake in
`functions.php` could. WordPress emails the site's admin address a recovery link.
In recovery mode you can deactivate Dogwood Utility, which brings the site back
with the custom code off. Over SFTP, the quick fix is to rename the file you just
edited so it starts with an underscore.

## Updates

There are none, on purpose. The header says `Update URI: false`, so WordPress
never checks anywhere for a newer copy, and no update can overwrite a site's code.
Each site's copy is edited on that site.

The copy on GitHub is the blank starting point for new sites. In the repository's
Settings, tick "Template repository" so nobody mistakes it for a live site's code.
If you change the loader (`dogwood-utility.php`) there, existing sites keep the
loader they have until someone replaces that one file by hand.

## Never put these in this plugin

Passwords, API keys, tokens or licence keys. Anything in a plugin folder can end
up in a backup, a zip or a repository. Secrets go in `wp-config.php`.
