![](https://github.com/ImpressCMS/impresscms/blob/HEAD/htdocs/uploads/imagemanager/logos/img482278e29e81c.png?raw=true)

![GitHub Release](https://img.shields.io/github/v/release/impresscms/impresscms?display_name=release&logo=github&style=flat-square)
![GitHub Release](https://img.shields.io/github/v/release/impresscms/impresscms?include_prereleases&display_name=release&logo=github&style=flat-square)

[![FOSSA Status](https://app.fossa.com/api/projects/git%2Bgithub.com%2FImpressCMS%2Fimpresscms.svg?type=shield&issueType=license&style=flat-square)](https://app.fossa.com/projects/git%2Bgithub.com%2FImpressCMS%2Fimpresscms?ref=badge_shield&issueType=license&style=flat-square)
![Code Climate coverage](https://img.shields.io/codeclimate/coverage-letter/ImpressCMS/impresscms?logo=codeclimate&style=flat-square)


![Code Climate maintainability](https://img.shields.io/codeclimate/maintainability/ImpressCMS/impresscms?logo=codeclimate&style=flat-square) <a title="Crowdin" target="_self" href="https://impresscms.crowdin.com/impresscms"><img src="https://badges.crowdin.net/e/f7817e813865fde0509c454ad1ee4c11/localized.svg" /></a>

![Mastodon Follow](https://img.shields.io/mastodon/follow/109613696614549139?domain=https%3A%2F%2Fphpc.social&style=flat-square&logo=mastodon)
<a href="https://www.facebook.com/ImpressCMS/">
<img src="https://img.shields.io/badge/facebook-%3F%3F%3F-%233C5A99.svg?logo=facebook&style=flat-square" alt="FaceBook" /></a>



# ImpressCMS 2.0.4
ImpressCMS is a community developed Content Management System build on PHP and MySQL with a focus on speed, support for multiple languages and security

This tool makes maintaining a website as easy as writing a word document.

ImpressCMS is the ideal tool for multi-lingual websites : both the user interface and the content itself can handle multiple languages.

ImpressCMS has these features:
<details>
	<summary>📦 Modules support</summary>
	<blockquote>Website content is managed by separate content modules/web applications. Simply install the module which has the features you need: a news module, forum module, photo album module, there are many many third party modules to choose from.</blockquote>
</details>
<details>
	<summary>🗃️ Database-driven</summary>
	<blockquote>ImpressCMS uses a database to store the data required for running your ImpressCMS site. MySQL and MariaDB is currently supported. Support for other DBMS's is coming soon.</blockquote>
</details>
<details>
	<summary>🌈 Theme-based skinnable interface</summary>
	<blockquote>ImpressCMS is driven by a powerful theme system. Both admins and users can change the look of the entire web site with just a click of a mouse. There are also hundreds of quality themes available for download!</blockquote>
</details>
<details>
	<summary>👥 Versatile Group Permissions System</summary>
	<blockquote>Powerful and user-friendly permissions system which enables administrators to set permissions by group for any registered or all anoymous users.</blockquote>
</details>
<details>
	<summary>🌐 Multi-byte Language Support</summary>
	<blockquote>Fully supports multi-byte languages, including Japanese, Simplified and Traditional Chinese, Korean, etc.</blockquote>
</details>

## What can you do with it?

ImpressCMS can be used for many types of websites. The system is highly scalable and it can be used for example as an intranet for a company with 20,000 employees as well as for building a simple 5-page website for the promotion of your company.
The system is extremely useful for managing online communities because it has the ability to create user groups and assign permissions for managing content to each different group.

For each type of website ImpressCMS offers different functionality with a collection of free modules that are available on [https://www.impresscms.org/modules/downloads/](https://www.impresscms.org/modules/downloads/). A few examples of what you can do with them:

* Publish news of your organization
* Let visitors contact you through a state of the art customizable contact form
* Create and manage articles
* Add a forum to your site
* Sell products through your website using an online store
* ...and many more


## Installation

To install and use this package, transfer this package to your web server, putting the contents of the htdocs/ folder in your web root, and follow the steps of the installer.

More detailed installation instructions are available [on the ImpressCMS site](https://www.impresscms.org/modules/simplywiki/index.php?page=Installation)

## Do you need any help?

You can find our official documentation at [our wiki](https://www.impresscms.org/modules/simplywiki/).

Also, help could be found on [our official forums](https://www.impresscms.org/modules/iforum/).

## How to contribute?
### Code contribution
Open an [issue](https://github.com/ImpressCMS/impresscms/issues/new) or send us a [pull request](https://github.com/ImpressCMS/impresscms/pulls). If you plan on working on more than just a simple bugfix, discuss your plans first on the forums.

New development happens on `main`, which holds the next release (currently **2.1**). Branch from `main` for new features and for fixes that only concern 2.1.

Released versions are maintained in branches named `MAJOR.MINOR.x`. For a fix to **2.0**, branch from `2.0.x`; once it is merged, the fix is ported to `main` as well.

If you not sure how can be possible to work with Git or/and GitHub, try [interactive GitHub tutorial](https://skills.github.com).
### Translation
ImpressCMS is built to work with multiple languages, for the user interface of the administration interface to the content managed on the site.

We use Crowdin to manage our translations, please check out [https://impresscms.crowdin.com](https://impresscms.crowdin.com/u/projects/1)
## Package creation
`bin/build-package` builds a release zip with the contents of `htdocs/` in the root of the archive, ready to be uploaded to a web root.

```bash
php bin/build-package [--from=<git ref>] [--to=<git ref>] [--output=<zip>]
```

- `--to` is the revision to package (`--ref` is an alias). It defaults to `HEAD`, the commit your working directory is currently on.
- `--from` is an optional base revision. When given, the zip only contains the files added or modified between `--from` and `--to`, for example `php bin/build-package --from=v2.0.2 --to=v2.0.4`. Files deleted in that range are not packaged but listed in `DELETED-FILES.txt` in the root of the zip and printed by the script. Such a zip is a *patch package*: it also holds `PATCH-MANIFEST.json`, never contains `mainfile.php` or `install/`, and the script refuses the range when `htdocs/composer.json` or `htdocs/composer.lock` changed. Sites on ImpressCMS 2.1 and later can apply a patch package from *System Admin > Version*; see [docs/patch-updates.md](docs/patch-updates.md).
- `--output` is the zip file to write. It defaults to `var/dist/<version>-<commit>.zip`, for example `var/dist/impresscms-2.0.4-beta-ec86ae111.zip`, or `var/dist/<version>-<from>-to-<commit>.zip` with `--from`. The version comes from `htdocs/include/version.php`.

The script selects a **revision**, not a branch. The ref is resolved to a commit with `git rev-parse`, so a branch name, a tag or a commit hash all work (for example `--to=2.0.x` or `--to=v2.0.4_beta`). Only what is committed in that revision ends up in the package: uncommitted changes and files ignored by Git are never included. The short commit hash is part of the file name, so you can always see which commit a package was built from.

Without `--to` the script packages whatever branch is checked out. For a release, pass a tag or an explicit branch so the result does not depend on the current checkout.

To build all patches of a release at once, `bin/build-patches` reads the git tags and builds one patch from every earlier tag in the same MAJOR.MINOR series:

```bash
php bin/build-patches [--to=<tag>] [--include-prereleases] [--output-dir=<dir>]
```

Without `--to` the target is the highest final release tag; pre-release tags are used as the starting version only with `--include-prereleases`, or when the target is a pre-release itself. The patches are written to `var/dist/patches/<tag>/`. See [docs/patch-updates.md](docs/patch-updates.md#all-patches-of-a-release-from-the-git-tags).

The PHP `zip` extension is required, and both scripts run on PHP 7.4 or later.

## License
<a href="https://app.fossa.io/projects/git%2Bgithub.com%2FImpressCMS%2Fimpresscms?ref=badge_large"><img src="https://app.fossa.io/api/projects/git%2Bgithub.com%2FImpressCMS%2Fimpresscms.svg?type=large" alt="FOSSA Status" align="right" /></a>
ImpressCMS is licensed right now in <a href="https://github.com/ImpressCMS/impresscms/blob/HEAD/LICENSE">GPL 2.0 license</a> but is depended on libraries that uses other compatible open source licenses.

Quick summary what GPL 2.0 really means can be found at [TLDRLegal website](https://tldrlegal.com/license/gnu-general-public-license-v2).

We use FOSSA to detect if there are any incompatibilities and if there is any solve them. The graphic on the right is used to iliustrate what licenses are used when project is installed.
