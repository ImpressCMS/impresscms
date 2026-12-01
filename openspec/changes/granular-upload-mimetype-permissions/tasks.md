## 1. Database schema and seed data

- [x] 1.1 Add the `category` column to `system_mimetype` and drop `dirname` in `install/sql/mysql.structure.sql`
- [x] 1.2 Add the `system_uploadcontext` table (`contextid`, `mid`, `name`, `title`, `source`, `orphaned`, unique key on `(mid, name)`) in `mysql.structure.sql`
- [x] 1.3 Update the `system_mimetype` seed in `mysql.data.sql`: set categories, add content-detection aliases (OOXML/ODF as `application/zip`, CSV/JSON as `text/plain`, …), and make sure every type that a core upload site accepts has an entry
- [x] 1.4 Replace the `use_extension` seed rows with `mime:<context>` rows for the system contexts `default`, `avatars`, `images`, `smilies` and `tplsets`, and seed the matching `system_uploadcontext` rows
- [x] 1.5 Add the system preference `upload_contentcheck_missing` (`fallback` | `reject`, default `fallback`) to the install data and the system module configuration definitions

## 2. Registry and context objects

- [x] 2.1 Extend `SystemMimetype` with `category` (select control), remove `dirname`, and validate a unique extension and a non-empty `types`
- [x] 2.2 On deleting a registry entry, delete every `mime:*` permission that refers to it
- [x] 2.3 Create the `SystemUploadcontext` IPF object and handler, with name validation (`^[a-z0-9_]{1,40}$`) and deletion rules (only admin-created or orphaned contexts can be deleted; deleting removes their permissions)
- [x] 2.4 Load the registry once per request and cache it, keyed by lower-case extension

## 3. Mimetype service (module API)

- [x] 3.0 Create `htdocs/libraries/Icms/File/Mimetype/`, register the legacy aliases (`icms_file_mimetype_Service`, `icms_file_mimetype_ContextSynchronizer`) in `Icms/aliases.php`, and extend `tests/Unit/File/AliasesTest.php`
- [x] 3.1 Create `Icms\File\Mimetype\Service` (D5, compatible with PHP 7.4) with `getAllowed()`, `isAllowed()`, `getAcceptAttribute()` and `getContexts()`, including the fallback to the `default` context with a debug notice
- [x] 3.2 Read permissions through `Icms\Member\Groupperm\Handler::getItemIds()` with the target module's mid and `mime:<context>`, cached per `(mid, context, groups)`. Never use `checkRight()` with the webmaster bypass
- [x] 3.3 Turn `SystemMimetypeHandler::AllowedModules()` and `AllowedMimeTypes()` into deprecated wrappers over the service
- [x] 3.4 Mark `Icms\Utils::mimetypes()` as deprecated
- [x] 3.5 PHPUnit tests in `htdocs/tests/Unit/File/Mimetype/` for the service: context fallback, intersection matching on any accepted type, no webmaster bypass, accept attribute

## 4. Uploader validation

- [x] 4.1 Add `setUploadContext($dirname, $context = 'default')` to `Icms\File\MediaUploadHandler`, defaulting to the current module, or `system` when there is none
- [x] 4.2 Replace the extension resolution with the registry lookup through the service
- [x] 4.3 Implement the content check with `finfo`, comparing against the entry's accepted types, and add the content mismatch error
- [x] 4.4 Implement the `upload_contentcheck_missing` behaviour (fallback or reject) and its error message
- [x] 4.5 Rewrite `checkMimeType()` in the spec order: denied list, permission, intersection with the code list (match on any accepted type), with a distinct error for each
- [x] 4.6 PHPUnit tests for `checkMimeType()` (refusal per check, content mismatch with fixture files, fallback and reject without `finfo`)
- [x] 4.7 Add the new error constants to the uploader language files (english, plus placeholders for the other languages)

## 5. Module install, update and uninstall

- [x] 5.0 Create `Icms\File\Mimetype\ContextSynchronizer` with `install()`, `update()` and `uninstall()`, and call it from both `modules/system/admin/modulesadmin/modulesadmin.php` and `install/modulesadmin.php`
- [x] 5.1 Parse `$modversion['upload_contexts']`, including `category:<name>` shortcuts, and validate names
- [x] 5.2 On install: create the declared contexts and grant their defaults; skip and log unknown extensions; create `default` as a copy of `system/default` when it is not declared
- [x] 5.3 On update: create new contexts with defaults, leave existing permissions untouched, mark undeclared module contexts as orphaned, and clear the mark when a context is declared again
- [x] 5.4 On uninstall: delete the module's `system_uploadcontext` rows, and check that `deleteByModule()` removes the `mime:*` permissions

## 6. Core call sites

- [x] 6.1 `edituser.php` and `modules/system/admin/avatars/main.php` → `system/avatars`
- [x] 6.2 `modules/system/admin/images/main.php`, `images/browser.php` and `editors/CKeditor/imagebrowser.php` → `system/images`
- [x] 6.3 `modules/system/admin/smilies/main.php` → `system/smilies`
- [x] 6.4 `modules/system/admin/tplsets/main.php` → `system/tplsets` (settle the tar/gz open question from the design)
- [x] 6.5 IPF: add a context argument to `enableUpload()` / `setUploaderConfig()` (defaulting to the handler's itemname), and pass module and context in `icms_ipf_Controller`

## 7. Admin UI

- [x] 7.1 Registry tab: category column and category filter in the mimetype table
- [x] 7.2 Contexts tab: a list per module (source, orphaned badge, title), with create, edit and delete for admin-created and orphaned contexts
- [x] 7.3 Permissions screen: pick a module and a context, show the `icms_form_Groupperm` matrix with categories as parent nodes, and save by replacing the `mime:<context>` rows for that mid
- [x] 7.4 Show a notice in the matrix when the webmasters group has no permissions in a system context
- [x] 7.5 Update the template `system_adm_mimetype.html` and the mimetype language files (english, nederlands, plus placeholders)

## 8. Content detection availability

- [x] 8.1 Installer requirement check: `fileinfo` as recommended, with a warning that does not block; add `ext-fileinfo` under `suggest` in `htdocs/composer.json`
- [x] 8.2 Show an admin control panel warning and a line on the system information page when `fileinfo` is missing

## 9. Upgrade migration

- [x] 9.1 Add a system module update step (dbversion 51 in `modules/system/include/update.php`, and `ICMS_SYSTEM_DBVERSION` → 51) that backs up `dirname` and `use_extension` into `system_mimetype_legacy`
- [x] 9.2 Add `category` and the aliases to the existing rows (only adding), and create `system_uploadcontext` with `default` for every installed module plus the system contexts
- [x] 9.3 Grant the system contexts according to today's hardcoded lists and the current holders of `use_extension`; copy the `use_extension` grants to `mime:default` per module, respecting the old `dirname` values
- [x] 9.4 Delete the `use_extension` rows, drop `dirname`, and add the new preference
- [x] 9.5 After migration, report every context that has no permissions

## 10. Verification

- [x] 10.1 Fresh install: avatar, image, smilie and template uploads work as before for webmasters and registered users
- [x] 10.2 Upgrade from a 2.1-dev database at dbversion 50, and from a 2.0.x database: the same uploads still work, and no `use_extension` rows remain
- [x] 10.3 Scenarios from the specs: a renamed `.exe` as `.jpg` is refused; per-module differences for PDF; the intersection cases; webmaster without permission is refused; the fallback and reject modes without `fileinfo`
- [x] 10.4 Module lifecycle: install with declarations, update that removes a context (orphaned), update that declares it again, uninstall cleanup
- [x] 10.5 Run `composer test` on PHP 7.4 and on PHP 8.4
- [x] 10.6 Run `openspec validate granular-upload-mimetype-permissions --strict`

## 11. Documentation

- [x] 11.1 Webmaster documentation in `docs/`: the registry and categories, contexts, the permission matrix, no webmaster bypass, **creating your own contexts** (they only take effect when code uploads with that name, and modules can list them through the API), orphaned contexts and how to clean them up, and the `fileinfo` preference
- [x] 11.2 Developer documentation: declaring `upload_contexts` in `icms_version.php`, `setUploadContext()`, the intersection with `$allowedMimeTypes`, the service API (`getAllowed`, `isAllowed`, `getAcceptAttribute`, `getContexts`), and the context argument for IPF `enableUpload()`
- [x] 11.3 Entries in `changelog.md`, `language_changelog.md` and `release_notes.md`, including the breaking changes and the deprecations
