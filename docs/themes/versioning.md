# Theme versions

Themes in `htdocs/themes/` can declare a version. ImpressCMS records the installed version of each theme, shows when the files on disk are newer, and runs the theme's update when an administrator asks for it. Admin themes in `modules/system/themes/` are not versioned this way.

## What counts as a theme

A folder directly inside `themes/` that contains at least one of `theme.html`, `theme.html.tpl`, `theme_admin.html` or `theme_admin.html.tpl`.

## composer.json

Describe the theme in a `composer.json` in the theme folder. It is only read as JSON; nothing in the theme folder is executed to read it.

```json
{
	"name": "vendor/my-theme",
	"description": "A theme for my site",
	"type": "impresscms-theme",
	"version": "1.2.0",
	"license": "GPL-2.0-or-later",
	"authors": [{ "name": "Jane Doe" }],
	"extra": {
		"impresscms": {
			"name": "My theme",
			"screenshot": "shot.png"
		}
	}
}
```

| Field | Required | Meaning |
|---|---|---|
| `type` | yes | Must be `impresscms-theme`, otherwise the file is ignored. |
| `version` | yes | A Composer version: `1.2.0`, `2.0.0-beta1`, `v3.1`. |
| `name` | no | The Composer package name. When set, the Themes page asks Packagist whether a newer stable release exists. |
| `extra.impresscms.name` | no | Name shown in the admin area; defaults to the folder name. |
| `extra.impresscms.screenshot` | no | Image inside the theme folder (relative path, no `..`). |
| `description`, `authors`, `license` | no | Shown in the admin area. |

A theme without `composer.json` keeps working; it is shown as "no version information". A `composer.json` that is not valid JSON or has an invalid version is reported on the Themes page.

If you publish the theme on Packagist, keep `version` equal to the git tag of each release. Composer normally derives the version from the tag; ImpressCMS needs it in the file because themes are often copied by hand.

## How updates work

1. The first time a theme is seen (on upgrade, at install, or when the Themes page is opened) it is recorded at the version it declares. Its update script is not run.
2. After you upload newer files, **System Admin > Themes** shows "Update available" when the declared version is higher than the recorded one. A lower declared version is reported as older files; no update is offered.
3. Choose **Update**. ImpressCMS runs the theme's update script, if it has one, records the new version and clears the compiled templates.

## theme_update.php

An optional `theme_update.php` in the theme folder runs during the update. It must return a function that receives the previously recorded version and a list to add messages to, and returns `true` on success:

```php
<?php
return function (string $previousVersion, array &$messages): bool {
	if (version_compare($previousVersion, '1.2.0', '<')) {
		// changes needed when coming from a version before 1.2.0
		$messages[] = 'Migrated the settings to the 1.2 format.';
	}
	return true;
};
```

If the function returns anything but `true` or throws an error, the recorded version stays unchanged and the error is shown; the update can be run again after the problem is fixed. The script runs with the rights of the web server, only when an administrator starts the update.

## Not covered

Installing or updating theme files through `composer require` / `composer update`, and uploading themes from the admin area, are not supported.
