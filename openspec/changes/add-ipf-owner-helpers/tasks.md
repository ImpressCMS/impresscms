## 1. Entity

- [ ] 1.1 Add `initOwnerVar()` to `htdocs/libraries/Icms/Ipf/Entity.php`: INT field, `user` control, default `{item}_uid`, current user (or 0) as default value, error when an owner field is already declared
- [ ] 1.2 Return the linked user name (anonymous name when 0 or deleted) for the owner field in `getVar($key, 's')`, cached per object
- [ ] 1.3 Add `getOwnerId()`, `isOwnedBy($user = null)` and `userCanEdit($user = null)`, with the admin check `icms_userIsAdmin($this->handler->_moduleName)`

## 2. Handler

- [ ] 2.1 Add `public $submitGroupsConfig = 'poster_groups';` and `userCanSubmit($user = null)` to `Ipf/Handler.php`: module admin, then group ids (anonymous group for guests) against the configuration entry with `array_intersect()`, false when the entry is missing
- [ ] 2.2 Add `getOwnersArray()` with one `SELECT DISTINCT` on the owner field and a user list for those ids, sorted by name

## 3. Controller and form

- [ ] 3.1 Skip the owner field in `Controller::postDataToObject()` outside the admin area
- [ ] 3.2 Leave the owner field out of `Form\Base` outside the admin area
- [ ] 3.3 Check `userCanEdit()` (existing objects) and `userCanSubmit()` (new objects) in `storeFromDefaultForm()` outside the admin area, redirecting with `_NOPERM` on refusal
- [ ] 3.4 Check `userCanEdit()` in `handleObjectDeletionFromUserSide()` before the confirmation and before deleting
- [ ] 3.5 Keep all four paths unchanged for entities without an owner field

## 4. Tests

- [ ] 4.1 Unit tests in `htdocs/tests/Unit/Ipf/` for the declaration (default name, new-object owner, anonymous, second owner field), display values (existing, deleted, raw) and the helpers (owner, other user, module admin, anonymous, other module's page)
- [ ] 4.2 Unit tests for `userCanSubmit()` (allowed group, no group, anonymous group, other configuration key, missing entry) and `getOwnersArray()`
- [ ] 4.3 Unit tests for the controller checks with a stub handler: forged owner ignored, edit and delete of someone else's item refused, submit without permission refused, admin area unchanged, entity without owner unchanged

## 5. Documentation

- [ ] 5.1 Write a guideline topic on IPF ownership for module authors, including the migration from hand-made `userCanEditAndDelete()` / `userCanSubmit()` (with the `icms-guideline-draft` skill)
- [ ] 5.2 Add an entry to `docs/changelog.md`

## 6. Verification

- [ ] 6.1 Run the unit test suite
- [ ] 6.2 On a local 2.1 site, with a content branch that adopts `initOwnerVar('content_uid')`: a member creates a page and becomes its owner; a forged owner in the form is ignored; another member cannot edit or delete it; a module admin can
- [ ] 6.3 Check the admin list's owner filter shows only users who own pages, and that the content blocks show the right edit links for an admin while browsing another module
- [ ] 6.4 Check that a module without an owner field (the system custom tags page, downloads before adoption) behaves as before
