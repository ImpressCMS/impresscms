## Why

Most IPF modules let users create items that they then own, and every one of them writes the same ownership code by hand: an owner field, "who may edit or delete this item", "who may submit a new item" (a group list in the module configuration), the owner's name or link for display, and the list of owners for an admin filter. The content module spends about 70 lines on it (`userCanEditAndDelete()`, `userCanSubmit()`, `getPoster()`, `getPostersArray()`, `content_uid()`), and imblogging and downloads repeat it with other field names (`post_uid`, `download_publisher`, `category_publisher`).

The hand-made versions differ and break in small ways:

- They depend on a global "is admin" variable that only exists on the module's own pages.
- The downloads module compares group ids with `array_intersect_key`, which checks the keys of the array and not the group ids.
- The content module defaults new items to user 1.
- The content module calls a method `uid()` that `Icms\Member` does not have (B8), which crashes page views.
- `Controller::handleObjectDeletionFromUserSide()` does not check ownership at all, so each module has to remember to check before calling it.

This is P10 of the IPF extensions planned to slim down the content module.

## What Changes

- New `initOwnerVar()` on IPF entities: declares the field that holds the owner's user id. The field name is chosen by the module, by default `{item}_uid`. A new object gets the current user as owner. The field shows the owner's name, linked to their profile, and the admin form edits it with the user selector.
- New entity helpers `getOwnerId()`, `isOwnedBy($user)` and `userCanEdit($user)`. Module administrators may edit every item, the owner may edit their own items, and anonymous visitors may edit none.
- New handler helpers `userCanSubmit($user)`, which checks the user's groups against a group list in the module configuration named by the handler (`poster_groups` by default), and `getOwnersArray()`, which lists the users who own at least one item, for admin filters.
- "Module administrator" is determined for the handler's own module, so the helpers also work in blocks, search and other modules.
- On the user side (outside the admin area), for entities that declare an owner:
  - The owner field is not shown on forms and a posted owner value is ignored.
  - Saving an existing item through the IPF controller requires `userCanEdit()`, and saving a new one requires `userCanSubmit()`.
  - `handleObjectDeletionFromUserSide()` refuses to delete an item the user cannot edit.
- Entities that do not declare an owner behave exactly as before. Not breaking.

## Capabilities

### New Capabilities
- `ipf-ownership`: declaring the owner of IPF items, and the edit, submit and display rules built on it.

### Modified Capabilities
<!-- none: openspec/specs/ has no existing capabilities -->

## Impact

- **Code**: `htdocs/libraries/Icms/Ipf/Entity.php` (owner declaration, display, helpers), `Ipf/Handler.php` (`userCanSubmit()`, `getOwnersArray()`, the submit configuration key), `Ipf/Controller.php` (user-side checks in `postDataToObject()`, `storeFromDefaultForm()` and `handleObjectDeletionFromUserSide()`), `Ipf/Form/Base.php` (owner field hidden on the user side).
- **Tests**: unit tests in `htdocs/tests/Unit/Ipf`.
- **Modules**: opt-in. The content module (content 2.0.0, separate repository):
  - Replaces `quickInitVar('content_uid', ...)` and `setControl('content_uid', 'user')` with `initOwnerVar('content_uid')`.
  - Removes `userCanEditAndDelete()`, `userCanSubmit()`, `getPoster()`, `getPostersArray()`, `content_uid()` and the ownership checks in `content.php`.
  - Builds its view-counter exception on `isOwnedBy()`.
- **Compatibility**: PHP 7.4 compatible. No database changes. Requires ImpressCMS 2.1; not backported to `2.0.x`.
