## Why

IPF text areas are shown with line breaks converted to `<br>` when the item's `dobr` field is on. Whether that is right depends on the editor used to write the text:

- **WYSIWYG editor:** it produces HTML with its own paragraphs, so `dobr` must be off, or the output gets double spacing.
- **Plain text area:** it needs `dobr` on.

The editor is chosen by the core: the site's default editor, if it is a WYSIWYG editor and the user's groups have the `use_wysiwygeditor` right for the module.

Modules work this out themselves:

- content and imblogging each have a `need_do_br()` method, about 15 lines, called in `beforeSave()`.
- content's copy only looks for the editor's old `xoops_version.php`. On `main` editors provide `icms_version.php`, with `xoops_version.php` as a deprecated fallback. For an editor that only has `icms_version.php`, content therefore turns `dobr` on for WYSIWYG text.
- content's copy also crashes for visitors who are not logged in, because `icms::$user` is null.
- The core has the same logic twice. The first copy, `icms_need_do_br()`, has the same crash for visitors. The second is inline in the `Dhtmltextarea` constructor.
- Other modules (news, downloads) show `dobr` as a yes/no field that the author has to set correctly by hand.

This is P15 of the IPF extensions planned to slim down the content module.

## What Changes

- **Automatic mode:** `initCommonVar('dobr', $displayOnForm, 'auto')` turns automatic mode on for an IPF entity:
  - The `dobr` field is not shown on forms.
  - When the object is saved from a form through the IPF controller, `dobr` is set from the editor that form used: off when it was a WYSIWYG editor, on otherwise.
- **One shared decision:** the editor decision becomes one core method, `Dhtmltextarea::usesWysiwyg($moduleId, $editor = null)`. It looks for `icms_version.php` first and then `xoops_version.php`, and treats a visitor who is not logged in as the anonymous group.
  - The `Dhtmltextarea` constructor uses it.
  - `icms_need_do_br()` uses it, so both always agree and the visitor crash is fixed.
- **Other saves:** objects saved without a form submission, such as counter updates, imports and code, keep their stored `dobr`.
- **Existing behaviour stays:** entities that call `initCommonVar('dobr')` with any other default keep today's behaviour. Not breaking.

## Capabilities

### New Capabilities
- `ipf-auto-dobr`: automatic line-break conversion for IPF text, decided by the editor used to write it.

### Modified Capabilities
<!-- none: openspec/specs/ has no existing capabilities -->

## Impact

- **Code:**
  - `htdocs/libraries/Icms/Form/Elements/Dhtmltextarea.php`: new static `usesWysiwyg()`, used by the constructor.
  - `htdocs/include/functions.php`: `icms_need_do_br()` delegates to `usesWysiwyg()`.
  - `htdocs/libraries/Icms/Ipf/Entity.php`: the `'auto'` default for `dobr`.
  - `htdocs/libraries/Icms/Ipf/Controller.php`: sets `dobr` in `postDataToObject()`.
- **Tests:** unit tests in `htdocs/tests/Unit/Form` and `htdocs/tests/Unit/Ipf`.
- **Modules:** opt-in.
  - The content module (content 2.0.0, separate repository) uses `initCommonVar('dobr', false, 'auto')`.
  - It removes `need_do_br()` and the `setVar('dobr', ...)` call in `beforeSave()`.
  - imblogging can do the same. news and downloads can switch from the manual yes/no field.
- **Compatibility:**
  - PHP 7.4 compatible. No database changes.
  - The crash fix in `icms_need_do_br()` changes behaviour only for visitors who are not logged in, who used to cause a fatal error.
  - Requires ImpressCMS 2.1; not backported to `2.0.x`.
