# ImpressCMS 2.0.6

This release of ImpressCMS realizes the majority of the original scope of the 2.0 release, defined almost 10 years ago. The focus is on providing compatibility with newer version of PHP (PHP7.4 up until PHP 8.4) and code cleanup. Existing modules that are compatible with the newer PHP versions should still work, as long as they are not using any of the deprecated functions that have been removed in this release.  

This version, ImpressCMS 2.0.6, requires PHP 7.4 and above and is a security hardening and bugfix release (SQL escaping in the criteria classes and user search, Protector 5.2.1, system update fix) compared to 2.0.5. The only database connection type is PDO.

## Installation

Unzip the contents of the 'htdocs' folder in the root folder of your site, and go in a browser to the address of your site. ImpressCMS will detect that no configuration is present, and will start the installation procedure to help you setup your site on your webserver.

## Update
After uploading the new files, update the System module (database version stays 50) and the Protector module. Third-party code that pre-escapes values passed to `icms_db_criteria_Item` is now escaped twice: this is safe, but values with quotes or backslashes may no longer match.

ImpressCMS 2.0 only has overlapping PHP version support (PHP 7.4)  with ImpressCMS starting 1.4.2. When updating from a previous version in the 1.4 or even 1.3 series, first do an upgrade to at least ImpressCMS 1.4.2 before continuing. When upgrading your PHP, please verify that the modules you use are compatible!

Depending on the version you are upgrading from, you can safely remove the /kernel and /class folders after a successful upgrade, those are no longer needed.

### Breaking change for module developers

`addElement()` now takes its first argument by value in `icms_form_Base`, `icms_form_elements_Tray`, and `icms_ipf_form_Base`. This lets callers pass elements created inline, such as `$form->addElement(new icms_form_elements_Hidden('op', 'save'))`.

If your module overrides any of these methods, remove the `&` from the first parameter in the override before upgrading. PHP raises a fatal signature compatibility error when it loads a subclass that still declares the first parameter by reference. Keep the remaining parameters compatible with the parent method.

## Known issues

None so far. If you encounter any problems, please log a ticket at https://github.com/ImpressCMS/impresscms/issues/new/choose
