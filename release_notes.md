# ImpressCMS 2.0.4

This release of ImpressCMS realizes the majority of the original scope of the 2.0 release, defined almost 10 years ago. The focus is on providing compatibility with newer version of PHP (PHP7.4 up until PHP 8.4) and code cleanup. Existing modules that are compatible with the newer PHP versions should still work, as long as they are not using any of the deprecated functions that have been removed in this release.  

This version, ImpressCMS 2.0.4, requires PHP 7.4 and above and includes security hardening (CSRF protection, login redirect validation), an optional session keep-alive and several bugfixes compared to the previous release. Because of this requirement, the only database connection type is PDO. If your site is using the MySQL connection type, you will need to switch prior to moving to this version.
## Installation

Unzip the contents of the 'htdocs' folder in the root folder of your site, and go in a browser to the address of your site. ImpressCMS will detect that no configuration is present, and will start the installation procedure to help you setup your site on your webserver.

## Update
ImpressCMS 2.0 only has overlapping PHP version support (PHP 7.4)  with ImpressCMS starting 1.4.2. When updating from a previous version in the 1.4 or even 1.3 series, first do an upgrade to at least ImpressCMS 1.4.2 before continuing. When upgrading your PHP, please verify that the modules you use are compatible!

Depending on the version you are upgrading from, you can safely remove the /kernel and /class folders after a successful upgrade, those are no longer needed.

## Known issues

None so far. If you encounter any problems, please log a ticket at https://github.com/ImpressCMS/impresscms/issues/new/choose

## Coming in 2.1: upload permissions per module

ImpressCMS 2.1 replaces the global mime type permission with permissions per module, per upload context and per group, managed in System » Mime types. Uploaded files are also checked on content (PHP extension fileinfo).

- **Run the system module update right after updating the files.** It moves the old settings to the new model and lists every upload context that ends up without permissions. Until it has run, uploads are refused.
- **Webmasters no longer bypass upload permissions**: they need permissions like any other group.
- **Modules that pass their own list of mime types** to the uploader are now also subject to the permissions of their upload context.

See `docs/upload-permissions.md` (webmasters) and `docs/upload-permissions-developers.md` (module developers).
