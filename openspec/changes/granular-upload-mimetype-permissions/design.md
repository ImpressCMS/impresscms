## Context

See `proposal.md` (Why). This design targets the `2.1-dev` branch. Relevant facts there:

- Core classes live under the PSR-4 namespace `Icms\` (`htdocs/libraries/Icms/`). Legacy `icms_*` names resolve through the central map `Icms/aliases.php` and `libraries/Autoloader.php`, and `tests/Unit/*/AliasesTest.php` covers that map.
- Composer manages the dependencies (`htdocs/composer.json`, platform PHP 7.4.33, supported `>=7.4 <8.5`). `ext-fileinfo` is not listed. PHPUnit 9.6 runs the tests in `htdocs/tests/`.
- The system module is at dbversion 50 (`ICMS_SYSTEM_DBVERSION`). Update steps are added in `modules/system/include/update.php`.
- Module install and update logic exists twice: `modules/system/admin/modulesadmin/modulesadmin.php` and `install/modulesadmin.php`.
- `Icms\Member\Groupperm\Handler::checkRight()` has `$webmasterAlwaysTrue = true` by default. `getItemIds()` has no such bypass.
- The mimetype admin, the SQL seed data and all upload call sites are unchanged compared to `2.0.x`.
- `Icms\File\MediaUploadHandler` resolves the type from the extension through `\Icms\Utils::mimetypes()`, the only consumer of that map. It consults `SystemMimetypeHandler::AllowedModules()` only when the caller passes no type list. Every core caller passes a list.
- `system_mimetype` has 119 seeded rows (`extension`, `types`, `name`, `dirname`). Only 12 rows carry `dirname='system'`.
- The `use_extension` grants are stored in `group_permission` with `gperm_modid = 1` (system), through the IPF permission handler.
- `group_permission` has `gperm_name varchar(50)` and index `(gperm_name(10), gperm_modid, gperm_groupid)`. `icms_member_groupperm_Handler::deleteByModule($mid)` already runs on module uninstall.
- `icms_form_Groupperm` renders a tree of items × groups with checkboxes.
- IPF handlers keep `_allowedMimeTypes = 0` by default. `icms_ipf_Controller` (around line 170) creates the uploader.

## Goals / Non-Goals

**Goals:**
- One resolution path: registry, then content check, then permissions, then code limits.
- Reuse `group_permission` rather than inventing a new permission store.
- Keep every existing core upload working after migration, without touching any configuration.
- Third-party modules keep working without code changes.

**Non-Goals:**
- Virus scanning, image re-encoding, and SVG sanitising. SVG is not granted in any default.
- Quotas per user or per group.
- Per-item permissions (for example per forum). A module that needs those can define extra contexts.

## Decisions

### D1. Permissions in `group_permission`, keyed by target module and context
- `gperm_modid` = the mid of the target module
- `gperm_name` = `mime:<context>`
- `gperm_itemid` = `mimetypeid`

Why: uninstall cleanup through `deleteByModule()` is free, lookups use the existing `getItemIds($name, $groups, $mid)`, and the storage pattern is familiar.

Alternatives: a dedicated `(mimetypeid, mid, context, groupid)` table, which duplicates infrastructure and needs its own cleanup hooks. Keeping `dirname` plus `use_extension` cannot express the requirement.

Permission checks MUST use `getItemIds()`, or `checkRight(..., $webmasterAlwaysTrue = false)`. The default of `checkRight()` would silently reintroduce the webmaster bypass that the spec forbids.

The context name limit of 40 characters (spec) leaves room under `varchar(50)` for the prefix `mime:` and future suffixes. The index prefix of 10 characters is shared by all `mime:` rows, but `gperm_modid` follows it in the index, so lookups stay selective.

### D2. New table `system_uploadcontext`
Columns: `contextid`, `mid`, `name`, `title`, `source` (`module` | `admin`), `orphaned` (bool), with a unique key on `(mid, name)`.

Contexts need persistence beyond `icms_version.php`, for three reasons:
- webmaster-created contexts,
- the orphaned flag,
- titles for contexts the module no longer declares.

The `default` row is created for every module on install, and for all installed modules in the migration. The table is managed as an IPF object in `system/admin/mimetype` (a "Contexts" tab).

### D3. Declaration format in `icms_version.php`
```
$modversion['upload_contexts'] = [
    'attachments' => [
        'title'     => '_MI_NEWS_UPLOAD_ATTACHMENTS',     // constant name, translated when shown
        'mimetypes' => ['pdf', 'zip', 'docx'],   // registry extensions, or 'category:images'
        'groups'    => [ICMS_GROUP_ADMIN, ICMS_GROUP_USERS],
    ],
];
```
Extensions rather than mime types, because the registry is keyed by extension. Shortcuts with `category:<name>` keep declarations short. The sync logic lives in one class, `Icms\File\Mimetype\ContextSynchronizer`, with `install($module)`, `update($module)` and `uninstall($module)`. Both copies of `modulesadmin.php` (system admin and installer) call it, so the logic is not duplicated a third time.

### D4. The uploader API
- New optional setter, or a new constructor argument: `setUploadContext(string $dirname, string $context = 'default')`. The constructor signature stays compatible.
- The `$allowedMimeTypes` argument keeps its position and becomes the code limit for the intersection.
- `checkMimeType()` is rewritten to implement the spec order.
- The extension resolution moves to a registry lookup that is cached per request (one query, all rows).

### D5. Service for modules
A core class `Icms\File\Mimetype\Service` in `libraries/Icms/File/Mimetype/`, with the legacy alias `icms_file_mimetype_Service` registered in `Icms/aliases.php`. The code must stay compatible with PHP 7.4: no `match`, enums, `readonly` or constructor promotion. It wraps the system mimetype and context handlers, and exposes:
- `getAllowed($dirname, $context, $groups = null)`
- `isAllowed($extOrMime, $dirname, $context, $groups = null)`
- `getAcceptAttribute($dirname, $context)`
- `getContexts($dirname)`

The uploader uses the same service, so query results and upload results cannot diverge. Results are cached per request, keyed by `(mid, context, groups)`.

### D6. Content detection
- Detection uses `finfo(FILEINFO_MIME_TYPE)` on the temp file. The detected value is compared, case-insensitively, against the accepted types of the entry.
- If the `fileinfo` extension is missing, the new system preference `upload_contentcheck_missing` (`fallback` | `reject`, default `fallback`) applies.
- The warning is shown through the existing admin warning mechanism and on the system information page.
- The installer requirement check adds `fileinfo` as recommended, not required.
- `composer.json` lists `ext-fileinfo` under `suggest`, not under `require`. Putting it under `require` would make Composer refuse to install on servers without it, which contradicts the fallback option.

### D7. Intersection semantics
A code-supplied list matches if **any** accepted type of the entry is in it. This keeps lists that contain legacy aliases (`image/pjpeg`, `image/x-png`) working. The denied list is checked against all accepted types plus the detected type.

### D8. Context fallback
An unknown context falls back to `default`, with a debug notice; it is not rejected. Why: modules may ship code before their declaration is synchronised (for example after a file upload but before the module update), and `default` is itself admin-controlled.

### D9. Default context for modules without declarations
The system module's `default` context acts as a template: a newly installed module without a `default` declaration gets a copy of its permissions. Webmasters tune one place to control what legacy modules get.

### D10. Admin UI
In `system/admin/mimetype`:
- **Registry** tab: the existing table, plus a category column and a filter.
- **Contexts** tab: a list per module showing source, orphaned badge and title, with create, edit and delete for admin-created and orphaned contexts.
- **Permissions**: pick a module, then a context, to get a matrix: entries grouped by category as rows, groups as columns, and a per-category "all" checkbox per group. Saving replaces all `mime:<context>` rows for that `mid`.

  *Changed during implementation:* the matrix is a dedicated table instead of `icms_form_Groupperm`. That form lays out one row per group with a tree of items, posts to `system/admin/groupperm.php` (which refuses the system module, mid 1), and would need the categories as permission items of their own. The dedicated table posts to the mimetype page with a security token and validates the module, context, groups and registry ids before saving.

## Risks / Trade-offs

- **[Migration removes upload rights that admins rely on]** → The migration maps each core call site to a system context, seeded with the types its hardcoded list allows today and the groups that hold `use_extension` today (webmasters and registered users). Every other installed module gets a `default` context with a copy of the `use_extension` grants. A post-migration check lists contexts without any permissions.
- **[False content mismatches on valid files]** → Seed aliases for known cases (OOXML/ODF as zip, CSV/JSON as text/plain, SVG as text/xml). The error message names the detected type, so a webmaster can add an alias.
- **[More groups × types × contexts makes the UI heavy]** → Category grouping, toggling a whole category at once, and one context per screen.
- **[Third-party code that calls `AllowedModules()` / `AllowedMimeTypes()`]** → Keep both as deprecated wrappers over the service (they use the current module and `default` context), with a deprecation notice.
- **[A webmaster locks themselves out of images in the admin]** → Accepted, because there is no bypass by design. The matrix screen shows a notice when the webmasters group has no permissions in a system context.
- **[Performance]** → One registry query and one permission query per request per (module, context), cached in memory.

## Migration Plan

*Implementation note:* the automatic IPF upgrade drops columns that the object no longer declares, so `dirname` would be gone before step 51 runs. The module administration runs that upgrade right after including `update.php` and **before** calling `xoops_module_update_system()` (found while testing on a real install). The backup into `system_mimetype_legacy` (`icms_mimetype_upgrade_backup()`) therefore runs when `update.php` is loaded, and only while the `dirname` column exists. Step 51 (`icms_mimetype_upgrade_migrate()`, in `modules/system/include/update-mimetypes.php`) reads from the backup.

*Implementation note:* the upload context handler must live in `modules/system/admin/uploadcontext/class/`, because `icms_getModuleHandler()` looks there for system handlers. Every folder under `modules/system/admin/` is read by the system menu, the control panel blocks and the group form, so the folder has a `xoops_version.php` with `hasAdmin => 0` and `category => 0`; it has no admin page of its own.

*Changed during implementation (step 4):* in a 2.0.x seed every granted entry has `dirname = 'system'`, so copying grants "only to the modules listed" would leave every other module without permissions, while those modules could upload today through their code lists. Rule applied instead: a module that a webmaster named in at least one old module list keeps exactly the entries that list it; a module that no list names gets all old grants, like the template rule of D9.

System module update step: dbversion 51 in `modules/system/include/update.php`, with `ICMS_SYSTEM_DBVERSION` raised to 51:
1. Add the `category` column and fill it for the seeded rows. Extend `types` with the detection aliases, only adding to existing values.
2. Create `system_uploadcontext`. Insert `default` for every installed module, plus `avatars`, `images`, `smilies` and `tplsets` for system.
3. For each system context, grant the groups that held `use_extension` on the entries matching today's hardcoded list of that call site. Make sure those entries exist.
4. For every installed module, copy the `use_extension` grants to `mime:default` under that module's mid. Rows whose old `dirname` listed specific modules are copied only to those modules.
5. Delete the `use_extension` rows, and drop the `dirname` column.
6. Add the `upload_contentcheck_missing` preference.

Fresh installs get the same end state through `mysql.structure.sql` and `mysql.data.sql`.

Rollback: before step 5, the update stores the old `dirname` values and `use_extension` grants in a backup table `system_mimetype_legacy`, so a downgrade script can restore them. The backup table is removed in the next major version.

## Open Questions

- Whether the tplsets context needs the `tar`/`gz` entries in the registry, or keeps its own handling. To be checked when that call site is moved.
