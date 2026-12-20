## Context

See proposal.md for the motivation and specs/ipf-ownership/spec.md for the behaviour.

Relevant pieces on `main`:

- **Entity** (`Ipf/Entity.php`): `initVar()`, `quickInitVar()`, `initCommonVar()` (fixed names: `counter`, `weight`, `dohtml` ...), `setControl($key, 'user')` for a user selector, `getVar()` per data type.
- **Handler** (`Ipf/Handler.php`): `getModuleConfig()` reads the handler's module configuration; `updateCounter($object)` increments the `counter` column with one `UPDATE`.
- **Controller** (`Ipf/Controller.php`): `postDataToObject()` copies every posted field except those with a `label` control; `storeFromDefaultForm()` saves new and existing objects; `handleObjectDeletionFromUserSide()` deletes after a confirmation, with no permission check.
- **Admin context**: `include/cp_header.php` defines `ICMS_IN_ADMIN`; user-side pages do not.
- **Admin check**: `icms_userIsAdmin($dirname)` caches per module and falls back to `icms::$module` only when no dirname is given.
- **User display**: `Icms\Member\User\Handler::getUserLink($uid)` returns the linked name or the anonymous name.

In modules the owner field is named `content_uid`, `post_uid`, `download_publisher` and `category_publisher`; the "is admin" flag is a global set by each module's `include/common.php`.

2.1 must stay PHP 7.4 compatible.

## Goals / Non-Goals

**Goals:**
- One declaration gives a module the owner field, its display, and the edit, delete and submit rules.
- The rules hold for user-side IPF controller calls without the module repeating them.
- Existing fields and data are reused without migration.

**Non-Goals:**
- Item-level group permissions (`content_read`, `addPermission()`): unchanged, and combined with ownership by the module where needed.
- Several owners or co-authors per item.
- Ownership checks in the admin area: admin pages are already limited to module administrators.
- The open redirect through `redirect_page` in `handleObjectDeletionFromUserSide()`; worth its own fix.

## Decisions

### A dedicated declaration with a module-chosen field name
`initOwnerVar($key = null, $form_caption = '', $form_dsc = '')` calls `initVar()` with `XOBJ_DTYPE_INT`, sets the `user` control, and records the field name in `$this->ownerField` on the entity. The default name is `{item}_uid` (`$this->handler->_itemname`).
*Alternative:* `initCommonVar('uid')` with a fixed column name. Rejected: the four existing modules use three different names, and renaming columns would need data migrations.

### Owner of new objects set at creation
In the entity constructor path (when the object is new and `initOwnerVar()` runs), the default value is `icms::$user ? icms::$user->getVar('uid') : 0`. Loading an existing row overwrites it with the stored value, as for every default. This replaces the content module's default of 1 and its `setVar('content_uid', ...)` in `content.php`.

### Display through `getVar()`
For the owner field, format `s` returns `Icms\Member\User\Handler::getUserLink($uid)`; other formats return the integer. The result is cached per object for the request, so a list does one user lookup per object at most. With P8 (`format{Key}()`) this could become a formatter; this change does not depend on it.

### Admin check against the handler's module
`userCanEdit()` and `userCanSubmit()` call `icms_userIsAdmin($this->handler->_moduleName)`. Passing the dirname avoids the fallback to `icms::$module`, which is the wrong module in blocks and cross-module code, and replaces the per-module global.

### Submit groups from a named configuration entry
`Handler::userCanSubmit($user = null)` reads `getModuleConfig()[$this->submitGroupsConfig]`, where `public $submitGroupsConfig = 'poster_groups';` can be redeclared by the handler (the same pattern as the declared properties in `add-ipf-handler-conventions`). It compares group ids with `array_intersect()` on values. A visitor who is not logged in counts as a member of the anonymous group, so a module can allow anonymous submissions in its configuration.
*Behaviour difference:* content and imblogging return false for every anonymous visitor, whatever the configuration says. With this change their configuration decides. Their default `poster_groups` does not contain the anonymous group, so nothing changes unless an administrator adds it.

### Owners list with one query
`getOwnersArray()` runs `SELECT DISTINCT <owner> FROM <table>` and resolves the ids with the member handler's user list for those ids. This replaces `getUserList()` of all users, which content and imblogging use for their filter.

### User-side enforcement in the controller
The checks apply only when the entity has an owner field and `ICMS_IN_ADMIN` is not defined:

- `postDataToObject()` skips the owner field.
- `Form\Base` does not add the owner field.
- `storeFromDefaultForm()` checks `userCanEdit()` for existing objects and `handler->userCanSubmit()` for new ones before saving, and redirects with `_NOPERM` on refusal.
- `handleObjectDeletionFromUserSide()` checks `userCanEdit()` before showing the confirmation and again before deleting.

*Alternative:* leave enforcement to modules. Rejected: that is the status quo, and forgetting the check in one page is how unauthorised edits happen.
*Trade-off:* a module that deliberately let users edit items they do not own on the user side, through these IPF methods, must override `userCanEdit()`. None of the inspected modules does.

### View counter
No change to `Handler::updateCounter()`. Modules that skip counting the owner's own views use `isOwnedBy()` before calling it. This is the fix for B8 in content.

## Risks / Trade-offs

- [Pages that build their own user-side forms outside IPF are not covered] → The helpers are still available to them; documented.
- [`ICMS_IN_ADMIN` is missing on an admin page that does not include `cp_header.php`] → Such a page is treated as user side, which is the stricter behaviour; documented.
- [A redeclared `$submitGroupsConfig` that does not exist in the module configuration] → Only module administrators can submit; the guideline names this.
- [Display does a user lookup per object] → Cached per object; lists stay at one lookup per distinct owner when the member handler's cache is warm.

## Migration Plan

- No database changes.
- Module adoption (content 2.0.0, separate repository):
  1. Replace `quickInitVar('content_uid', ...)` and `setControl('content_uid', 'user')` with `initOwnerVar('content_uid')`.
  2. Remove `userCanEditAndDelete()`, `userCanSubmit()`, `getPoster()`, `getPostersArray()` and `content_uid()`, and the global `$content_isAdmin` uses that served them.
  3. Replace the ownership checks in `content.php` with the controller's.
  4. Use `getOwnersArray()` for the owner filter, and `isOwnedBy()` in the view-counter exception.
  5. Templates that used `content_posterid` or the poster link keep working through `getOwnerId()` and the display value.
- Rollback: revert the change; modules that adopted `initOwnerVar()` need ImpressCMS 2.1 with this change (declared through `add-module-core-requirement`).
