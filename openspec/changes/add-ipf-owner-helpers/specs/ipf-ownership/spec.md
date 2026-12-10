## Purpose

Lets an IPF module declare which field holds the owner of an item, and get the rules for who may edit, delete and submit items, and the display of the owner, from IPF instead of writing them by hand.

## ADDED Requirements

### Requirement: Declaring the owner field
An IPF entity SHALL be able to declare one field as its owner field by calling `initOwnerVar()`, optionally with the field name (default `{item}_uid`), a form caption and a description. The field SHALL store the owner's user id as an integer. An entity SHALL have at most one owner field. A new object SHALL get the id of the current user as owner, or 0 when the visitor is not logged in.

#### Scenario: Owner of a new object
- **WHEN** user 42 is logged in and a new object of an entity with `initOwnerVar('content_uid')` is created
- **THEN** its `content_uid` is 42

#### Scenario: Default field name
- **WHEN** the entity of item `post` calls `initOwnerVar()` without a field name
- **THEN** its owner field is `post_uid`

#### Scenario: Anonymous creator
- **WHEN** a visitor who is not logged in creates a new object of such an entity
- **THEN** its owner is 0

#### Scenario: Existing field and data
- **WHEN** a module whose `download_publisher` column holds user ids declares `initOwnerVar('download_publisher')`
- **THEN** existing rows load with their current owners and no table change is made

### Requirement: Displaying the owner
Reading the owner field in the display format (`getVar($key, 's')`, and the value in `toArray()`) SHALL return the owner's user name linked to their profile. When the owner is 0 or the user no longer exists, it SHALL return the site's name for anonymous users, without a link. Reading it in the edit or raw format SHALL return the user id.

#### Scenario: Existing owner
- **WHEN** an object's owner is user 42 with the name "anna"
- **THEN** `getVar('content_uid', 's')` returns a link to the profile of user 42 with the text "anna", and `getVar('content_uid', 'e')` returns 42

#### Scenario: Deleted owner
- **WHEN** an object's owner is a user id that no longer exists
- **THEN** the display value is the anonymous name, without a link

### Requirement: Ownership helpers
An entity with an owner field SHALL provide `getOwnerId()` (the stored user id), `isOwnedBy($user)` (true when the given user is logged in and is the owner) and `userCanEdit($user)`. `userCanEdit()` SHALL return true for an administrator of the handler's module, true for the owner, and false for anonymous visitors and other users. When no user is given, the current user SHALL be used. The administrator check SHALL use the handler's own module, also when the current page belongs to another module or is a block.

#### Scenario: Owner may edit
- **WHEN** user 42 asks `userCanEdit()` on an object owned by 42
- **THEN** the result is true

#### Scenario: Other user may not edit
- **WHEN** user 7, who is not an administrator of the module, asks `userCanEdit()` on an object owned by 42
- **THEN** the result is false

#### Scenario: Module administrator may edit
- **WHEN** an administrator of the content module asks `userCanEdit()` on any content object
- **THEN** the result is true

#### Scenario: Anonymous never owns
- **WHEN** a visitor who is not logged in asks `isOwnedBy()` or `userCanEdit()` on an object whose owner is 0
- **THEN** both results are false

#### Scenario: Used in a block of another module
- **WHEN** a block on a page of another module asks `userCanEdit()` on a content object for an administrator of the content module
- **THEN** the result is true

### Requirement: Submitting new items
A handler SHALL provide `userCanSubmit($user)`. It SHALL return true for an administrator of the handler's module. Otherwise it SHALL return true when one of the user's groups, or the anonymous group for a visitor who is not logged in, is in the group list stored in the module configuration under the handler's submit configuration key, and false otherwise. The key SHALL be `poster_groups` unless the handler declares another one. When the configuration has no such entry, only module administrators SHALL be allowed.

#### Scenario: Member of an allowed group
- **WHEN** the module configuration `poster_groups` contains group 2 and user 42 is in groups 2 and 5
- **THEN** `userCanSubmit()` returns true for user 42

#### Scenario: No allowed group
- **WHEN** `poster_groups` contains only group 4 and user 42 is in groups 2 and 5
- **THEN** `userCanSubmit()` returns false

#### Scenario: Anonymous submissions allowed
- **WHEN** `poster_groups` contains the anonymous group and a visitor who is not logged in asks
- **THEN** `userCanSubmit()` returns true

#### Scenario: Other configuration key
- **WHEN** a handler declares `downloads_allowed_groups` as its submit configuration key
- **THEN** `userCanSubmit()` uses that configuration entry

### Requirement: Owners for filters
A handler of an entity with an owner field SHALL provide `getOwnersArray()`, returning user id => user name for the users who own at least one item, sorted by name, so that an admin table can filter by owner without listing every user of the site.

#### Scenario: Owners only
- **WHEN** a site has 5,000 users and the content items are owned by users 1, 7 and 42
- **THEN** `getOwnersArray()` returns exactly those three users

### Requirement: Owner field on the user side
Outside the admin area, for an entity with an owner field, the IPF form SHALL NOT show the owner field, and the IPF controller SHALL ignore a posted value for it. In the admin area the owner field SHALL be shown with the user selector and its posted value SHALL be saved.

#### Scenario: Posted owner ignored on the user side
- **WHEN** user 42 submits the user-side form of a new object with a forged `content_uid` of 1
- **THEN** the object is saved with owner 42

#### Scenario: Administrator changes the owner
- **WHEN** an administrator saves the admin form of an object with `content_uid` set to 7
- **THEN** the object's owner is 7

### Requirement: User-side saving and deleting
Outside the admin area, for an entity with an owner field, the IPF controller SHALL refuse to save an existing object when the current user cannot edit it, SHALL refuse to save a new object when the current user cannot submit, and `handleObjectDeletionFromUserSide()` SHALL refuse to delete an object when the current user cannot edit it. A refusal SHALL change nothing and show the usual "no permission" message. Entities without an owner field SHALL keep the current behaviour.

#### Scenario: Editing someone else's item
- **WHEN** user 7 posts the user-side edit form of an object owned by 42
- **THEN** the object is not changed and user 7 gets the "no permission" message

#### Scenario: Deleting someone else's item
- **WHEN** user 7 confirms the user-side deletion of an object owned by 42
- **THEN** the object is not deleted and user 7 gets the "no permission" message

#### Scenario: Submitting without permission
- **WHEN** a user who cannot submit posts the user-side form for a new object
- **THEN** no object is created and the user gets the "no permission" message

#### Scenario: Entity without owner
- **WHEN** a module whose entity has no owner field uses the user-side controller methods
- **THEN** they behave as before this change
