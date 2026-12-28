# ImpressCMS 2.0.4

This release of ImpressCMS realizes the majority of the original scope of the 2.0 release, defined almost 10 years ago. The focus is on providing compatibility with newer version of PHP (PHP7.4 up until PHP 8.4) and code cleanup. Existing modules that are compatible with the newer PHP versions should still work, as long as they are not using any of the deprecated functions that have been removed in this release.  

This version, ImpressCMS 2.0.4, requires PHP 7.4 and above and includes security hardening (CSRF protection, login redirect validation), an optional session keep-alive and several bugfixes compared to the previous release. Because of this requirement, the only database connection type is PDO. If your site is using the MySQL connection type, you will need to switch prior to moving to this version.
## User administration (2.1)

The control panel now has one Users entry. Find Users and Mail Users are part of it: filter the users list (group, status, mail setting, registration and login dates, posts, text fields), and send a message to the selected users or to all users that match the filter. The old addresses (`admin.php?fct=findusers` and `admin.php?fct=mailusers`) still work and open the Users page. Removed users can be shown with the status filter and reactivated from the list.

## Installation

Unzip the contents of the 'htdocs' folder in the root folder of your site, and go in a browser to the address of your site. ImpressCMS will detect that no configuration is present, and will start the installation procedure to help you setup your site on your webserver.

## Update
ImpressCMS 2.0 only has overlapping PHP version support (PHP 7.4)  with ImpressCMS starting 1.4.2. When updating from a previous version in the 1.4 or even 1.3 series, first do an upgrade to at least ImpressCMS 1.4.2 before continuing. When upgrading your PHP, please verify that the modules you use are compatible!

Depending on the version you are upgrading from, you can safely remove the /kernel and /class folders after a successful upgrade, those are no longer needed.

## Known issues

None so far. If you encounter any problems, please log a ticket at https://github.com/ImpressCMS/impresscms/issues/new/choose
