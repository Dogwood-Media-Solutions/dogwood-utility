# Dogwood Utility

Loads one website's custom code. The plugin is the same on every Dogwood site and
is updated from GitHub. The custom code is different on every site and is never
updated from anywhere.

Those two things live in two different places:

| What | Where | Changes when |
|---|---|---|
| The plugin (the same everywhere) | `wp-content/plugins/dogwood-utility/` | Dogwood releases an update |
| This site's code (this site only) | `wp-content/dogwood-custom/` | A developer edits it on this site |

An update replaces the whole plugin folder. It never touches `dogwood-custom`,
because that folder is not inside the plugin.

**Never edit anything in the plugin folder on a site.** The next update erases it.

## Where things go

| You want to add | Put it in |
|---|---|
| PHP for this site | `wp-content/dogwood-custom/functions/custom-functions.php`, or a new `.php` file in that `functions` folder |
| CSS for this site | `wp-content/dogwood-custom/css/custom.css` |

The plugin creates `wp-content/dogwood-custom/` the first time it runs on a site,
with an empty `custom-functions.php`, an empty `custom.css` and one example file.
It never overwrites a file that is already there.

## Adding PHP

1. Open `wp-content/dogwood-custom/functions/custom-functions.php` and add your
   code below the marked line. For anything longer than a few lines, add a new
   file in the same folder instead, named for what it does
   (`gravity-forms-tweaks.php`). Every `.php` file in that folder loads
   automatically, in alphabetical order.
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

Put it in `wp-content/dogwood-custom/css/custom.css`. The plugin loads that file
on the front end straight after the theme's stylesheet, and skips it while it is
empty. Browsers get the new version as soon as the file changes. Page caches
(WP Rocket, LiteSpeed) still need their usual purge.

## If something breaks

A mistake in a site's PHP used to be able to take the whole site down. The plugin
now catches it:

- **A typo that stops the file from being read** (a missing semicolon or bracket):
  the site stays up. The custom code is switched off straight away.
- **An error while the files are loading** (a function declared twice, a call to a
  function that does not exist): the page that hit the error shows the WordPress
  "critical error" message once. The custom code is then switched off, and the
  next page loads.
- **An error later on, on one page or one form:** that one request shows the
  "critical error" message, and the custom code stays on for everyone else. It is
  switched off only if the error repeats: 3 errors inside 10 minutes.

When the custom code is switched off, all of the site's PHP files are off, not
only the broken one, until the problem is fixed. Two things tell you:

- An email (see "Alert emails" below).
- A red notice in the dashboard naming the file, the line and the error.

**To switch it back on, fix the file and save it.** The plugin notices that a file
in the folder changed and tries again on the next page load. If the error turns out
to be something else, re-saving any file in the folder does the same.

What this does not catch: custom code that calls WordPress or another plugin in a
way that makes *their* code fail after the files have loaded. WordPress recovery
mode cannot switch off this folder either, so fix those over SFTP by putting an
underscore in front of the file's name.

Because the custom code can be switched off, never make it the only lock on
something sensitive (hiding members-only content, blocking a login route). Use a
plugin or a server rule for that.

## Alert emails

When the custom code is switched off, the plugin sends one email with the site,
the file, the line and the error.

- By default it goes to the site's admin email (Settings > General). On many
  sites that is the client.
- To send every site's alerts to one Dogwood inbox, open `dogwood-utility.php`,
  find `DOGWOOD_UTILITY_ALERT_EMAIL` near the top, and put the address between
  the empty quotes. It takes one address. This repository is public, so use a
  shared inbox, not a personal address.
- One site can use a different address with this line in its `wp-config.php`:
  `define( 'DOGWOOD_UTILITY_ALERT_EMAIL', 'someone@example.com' );`

The email is sent the way the site sends all its mail. If the site's mail is
broken, the dashboard notice and the server error log still have the details.

## Installing on a new site

Plugins > Add New > Upload Plugin, choose the zip, then Activate. The site folder
appears straight away.

If the dashboard shows "the folder wp-content/dogwood-custom could not be
created", the server does not let WordPress write there. Create the folder over
SFTP and copy the contents of the plugin's `starter` folder into it.

**Pantheon sites:** Pantheon locks code folders on Test and Live, so the plugin
cannot create the folder there. Add `wp-content/dogwood-custom` (with the contents
of `starter`) in the Dev environment, commit it, and deploy it like any other code.
Later edits to the site's code go the same way.

## Updating a site from version 1.0.0

Version 1.0.0 kept the site's code inside the plugin, in `functions/` and `css/`.
**Updating replaces the plugin folder, so that code is erased unless you move it
first.** On every site that has any code in the plugin:

1. Over SFTP, create the folder `wp-content/dogwood-custom/`.
2. Copy the plugin's `functions` folder and `css` folder into it, so that you have
   `wp-content/dogwood-custom/functions/custom-functions.php` and
   `wp-content/dogwood-custom/css/custom.css`.
3. Update the plugin to 2.0.0.
4. Check the site.

Between steps 2 and 3 nothing changes on the site: version 1.0.0 does not look in
the new folder.

## Moving a site off the old theme (4.6.0 and earlier)

Old sites keep their custom code in the child theme's `functions.php`, below the
line "ADD YOUR CUSTOM CODES BELOW THIS LINE", and sometimes in `style.css`.
Installing theme 5 replaces both files, so move the code first.

Compare the site's `functions.php` with the stock 4.6.0 file. Anything that is not
in the stock file is that site's code.

1. Install and activate Dogwood Utility. It creates `wp-content/dogwood-custom/`.
2. In `wp-content/dogwood-custom/functions/`, rename `custom-functions.php` to
   `_custom-functions.php`. The underscore keeps it switched off for now.
3. Copy the site's own PHP into that file. Do not copy the stock theme functions
   (anything named `dogwood_...` that is also in the stock file).
4. Copy any site CSS from the theme's `style.css` (below the header comment) into
   `wp-content/dogwood-custom/css/custom.css`.
5. Install theme 5.
6. Straight away, rename the file back to `custom-functions.php`, then check the
   site.

Why the underscore: while the old theme still holds the same functions, loading
them a second time is an error. Doing steps 5 and 6 back to back keeps the gap to
a few seconds.

## Updates

The header says `Update URI: false`, so WordPress itself never looks anywhere for
a newer copy. Updates reach a site only when Dogwood releases them from the
`production` branch of this repository.

Everything in this repository goes to every site. Nothing site-specific belongs
here.

A `.gitignore` entry would not protect a site's file. It only keeps a file out of
GitHub. The update still replaces the whole plugin folder on the site, and a file
that is not in the update is removed with it. That is why the site's code lives in
a different folder.

## Branches

| Branch | What it is |
|---|---|
| `main` | Day-to-day work. Pushing here never reaches a site. |
| `production` | What every site installs. It changes only through an approved pull request from `main`. |

`production` is locked by a ruleset: no direct pushes, no force pushes, no
deleting it. A pull request into it needs one approval from a code owner and
green PHP checks before it can be merged. Release tags (`v*`) are locked too, so
a release cannot be moved to different code after it is made.

## Releasing a new version of the plugin

1. Make the change on `main` (or on a branch merged into `main`).
2. In `dogwood-utility.php`, change the version in both places so they match:
   the `Version:` line in the header at the top, and the
   `DOGWOOD_UTILITY_VERSION` line a little further down.
3. In `changelog.txt`, add a new entry at the top, above the last one, in the
   same shape: `[2.0.2] - (MM/DD/YYYY)`, then what was Added, Changed, Fixed or
   Removed.
4. Commit and push to `main`. Nothing is released and no site is told.
5. On GitHub, open a pull request with base `production` and compare `main`.
   GitHub checks the PHP on the pull request. A second person approves it.
6. Merge the pull request. GitHub checks the PHP, the two version lines and the
   changelog. If anything is wrong the run goes red on the Actions tab and says
   what to fix. If all is well it makes a **pre-release**. No site has been told
   yet.
7. Test on a staging site.
8. On GitHub, open the release, choose Edit, untick "Set as a pre-release", tick
   "Set as the latest release" and save. GitHub then tells every site in the
   list to pull the plugin.

A merge that does not change the version is checked the same way and releases
nothing.

Sites install whatever is on `production` at the moment they are told, not the
zip on the release. Between steps 6 and 8, do not merge anything else into
`production`. The zip on each release is for installing the plugin on a new site.

### One-time setup for each site

In the site's dashboard: Deployer for Git > the Dogwood Utility package > Edit.
Set **Branch** to `production` and save. A site still set to `main` will install
unreleased work the next time it is told to update.

Each site has its own Push-to-Deploy URL for this plugin in Deployer for Git. It
is not the same URL as the theme's.

### One-time setup for the site list

1. In this repository on GitHub: Settings > Environments > `production` >
   Environment secrets > Add environment secret.
2. Name it `WP_PLUGIN_UPDATE_URLS`.
3. Paste every site's Push-to-Deploy URL for Dogwood Utility, one per line. A
   line that starts with `#` is a note and is ignored.

The secret lives in the `production` environment, not with the repository's
other secrets. Only runs from the `production` branch or a `v*` release tag can
read it (Settings > Environments > `production` > Deployment branches and tags).
Do not add a copy under Settings > Secrets and variables > Actions: any workflow
on any branch could read that one.

GitHub never shows a secret again, so keep the master list somewhere private,
never in this repository. To add a site, add it to the master list and paste the
whole list into the secret again. To send the plugin to one site only: Actions >
Notify sites of plugin release > Run workflow, set "Use workflow from" to
`production`, and type part of its domain. A run started from `main` is blocked
before it can read the site list.

Every push to a site goes through the workflow. Do not add a webhook under
Settings > Webhooks for Deployer for Git: its URL would be visible to every
repository admin and would skip the release step.

The files that do all this are in the `.github` folder. Each one explains itself
in the comments at its top.

## Copying, moving and backing up a site

`wp-content/dogwood-custom/` is part of the site, like `uploads`. A full backup or
a full-site migration carries it. A tool that copies only plugins, themes and
uploads leaves it behind: check that the folder arrived, or copy it over SFTP.

Deleting the plugin from the Plugins screen leaves the folder where it is.

## Security notes

- **Every `.php` file in `wp-content/dogwood-custom/functions` runs on every page.**
  That is the point of the folder, and it is also where someone with file access
  would hide a backdoor. Official checksums do not cover it. Include the folder in
  every site scan and plugin audit, and question any file nobody on the team wrote.
- **Keep the `ABSPATH` check at the top of every file.** It stops the file from
  doing anything when it is opened directly in a browser.
- **The `.htaccess` file in the functions folder** blocks direct access as well, on
  servers that read `.htaccess` (Apache and LiteSpeed). The plugin adds it when the
  folder is created, and to an existing folder the next time an administrator
  opens the dashboard. It never changes one that is already there. Nginx servers
  ignore it, so the `ABSPATH` check is the protection that works everywhere.
- **Function names:** start them with the client's short name, not `dogwood_`.
  The theme and this plugin use `dogwood_`, and a matching name is an error.

## Never put these in the site folder or in this plugin

Passwords, API keys, tokens or licence keys. Anything under `wp-content` can end
up in a backup, a zip or a repository. Secrets go in `wp-config.php`.
