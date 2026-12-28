## Why

The Mimetypes admin page suggests that webmasters control which file types can be uploaded, but in practice it has almost no effect. Every core upload passes a hardcoded list of mime types, which bypasses the admin table entirely. The permission model also cannot express "group X may upload PDF in module A but not in module B", because module availability (`dirname`) and group permission (`use_extension`) are two independent axes. Modules have no API to ask which types they may accept. Uploads are also accepted on file extension alone, so the content of a file is never checked against its claimed type.

## What Changes

- The `system_mimetype` table becomes the single source of truth for mapping an extension to its accepted mime types. `icms_Utils::mimetypes()` is deprecated and no longer used by the uploader.
- A new `category` column groups mime types (images, documents, archives, …) for the admin UI.
- **Upload contexts** are introduced: a named upload purpose within a module, for example `news/attachments` or `system/avatars`.
  - Modules declare their contexts, with default mime types and default groups, in `icms_version.php` (`$modversion['upload_contexts']`).
  - Webmasters can also create their own contexts per module.
  - A context that a module no longer declares after an update is kept with its permissions, and is marked as orphaned.
- Upload permissions are stored per module, per context, per group and per mime type in `group_permission` (`gperm_modid` = the target module, `gperm_name` = `mime:<context>`, `gperm_itemid` = `mimetypeid`).
- The admin UI gains a permission matrix per module and per context: mime types grouped by category as rows, groups as columns.
- The uploader takes an explicit module and context. The final allowed set is the **intersection** of the list the code supplies (if any) and the permissions the user's groups hold. Webmasters have no bypass.
- **Content check**: the uploader detects the real mime type of the file content (PHP `fileinfo`) and requires it to be one of the accepted types for the file's extension. A new configuration option decides what happens when `fileinfo` is unavailable: fall back to the current check on extension plus image check (with a warning), or reject all uploads.
- A module-facing API to list allowed types, check one type, and produce an HTML `accept` attribute for a module, context and set of groups.
- All core upload call sites are moved to explicit contexts: avatars, images, the CKEditor image browser, smilies, tplsets, and the IPF controller.
- **BREAKING**: the `dirname` column and the `use_extension` permission are removed, and replaced by contexts plus `mime:<context>` permissions. A migration keeps today's effective behaviour.
- **BREAKING**: an upload that passes a code-supplied list is now also subject to admin permissions. Without the migrated defaults, it would be rejected.
- **BREAKING**: `SystemMimetypeHandler::AllowedModules()` and `AllowedMimeTypes()` are deprecated in favour of the new API.
- Webmaster documentation for contexts, the matrix, admin-created contexts, orphaned contexts and the `fileinfo` option. Developer documentation for declaring contexts and using the API.

## Capabilities

### New Capabilities
- `uploads/mimetype-registry`: the table that maps extensions to accepted mime types, with categories, as the single source of truth for type resolution.
- `uploads/upload-contexts`: declaring, creating, synchronising and orphaning upload contexts per module.
- `uploads/upload-permissions`: per module, per context and per group mime type permissions, the intersection rule, the admin matrix, and the module-facing query API.
- `uploads/upload-validation`: how the uploader resolves and validates a file (extension, content detection, intersection, denied list), and the `fileinfo` fallback configuration.

### Modified Capabilities
<!-- none: openspec/specs/ has no existing capabilities -->

## Impact

- **Target branch**: `2.1-dev`, which has PSR-4 `Icms\` classes, Composer, PHP 7.4–8.4 and PHPUnit.
- **Code**:
  - `htdocs/libraries/Icms/File/MediaUploadHandler.php`
  - `htdocs/libraries/Icms/Utils.php` (deprecation)
  - New classes under `htdocs/libraries/Icms/File/Mimetype/`, with legacy aliases in `htdocs/libraries/Icms/aliases.php`
  - `htdocs/modules/system/admin/mimetype/` (class, main, templates)
  - `htdocs/libraries/Icms/Ipf/Handler.php`, `htdocs/libraries/Icms/Ipf/Controller.php`
  - Module lifecycle: `htdocs/modules/system/admin/modulesadmin/modulesadmin.php` **and** the installer copy `htdocs/install/modulesadmin.php`
  - Upload call sites: `edituser.php`, `modules/system/admin/{avatars,images,smilies,tplsets}`, `editors/CKeditor/imagebrowser.php`
  - `htdocs/composer.json`: `ext-fileinfo` under `suggest`
  - PHPUnit tests under `htdocs/tests/Unit/File/`
- **Database**:
  - `system_mimetype`: drop `dirname`, add `category`, extend `types` with content-detection aliases.
  - New table for upload contexts.
  - `group_permission`: new `mime:<context>` rows; the `use_extension` rows are removed after migration.
  - Changes in `install/sql/mysql.{structure,data}.sql` and a system module update step: dbversion 50 → 51, in `modules/system/include/update.php` and `ICMS_SYSTEM_DBVERSION`.
- **Configuration**: a new preference for the behaviour when `fileinfo` is unavailable. The installer requirements and system info show the status of `fileinfo`.
- **Language files**: new constants for the system, mimetype and uploader language files.
- **Third-party modules**: modules that call `MediaUploadHandler` without a context fall back to the `default` context of their module. Modules that use IPF `enableUpload()` get a context derived from the handler. No code change is required to keep working, but upload contexts should be declared.
