## 1. Preparation

- [ ] 1.1 Confirm that ImpressCMS/impresscms#1841 is merged and create a branch from `main`
- [ ] 1.2 Add unit tests that record the criteria `Table::render()` builds now for filter, second filter, quick search and base criteria

## 2. Action definitions

- [ ] 2.1 Add `Icms\Ipf\BulkAction` with the types `delete`, `field`, `object` and `page`, defaults and validation
- [ ] 2.2 Add `Table::enableBulkActions()`: one checkbox column, repeated calls replace the actions, and an error for user-side tables, tree tables and composite keys
- [ ] 2.3 Test valid and invalid definitions, the forced confirmation, and that `addWithSelectedActions()` is unchanged

## 3. Resolving the selection

- [ ] 3.1 Move the filter and quick search code out of `render()` into a shared method; the tests of 1.2 must still pass
- [ ] 3.2 Add `Handler::getIds($criteria)`, which selects only the key column
- [ ] 3.3 Add `Table::getMatchingIds()` for selected ids and for all matching rows, always with the base criteria, and check the second filter value against the offered options
- [ ] 3.4 Test both reaches, ids outside the base criteria, non-numeric ids and duplicate ids

## 4. Execution

- [ ] 4.1 Add the session job: create, load, expire, remove, and refuse a job of another handler or an undeclared action
- [ ] 4.2 Add `Controller::handleBulkActions()` with the administrator check, action check, reach check and token check, and with confirmation as the fallback for a missing token
- [ ] 4.3 Add the confirmation page with action, number, object names (limited for large selections), token, and cancel
- [ ] 4.4 Add execution per object for `delete`, `field` and `object`, and pass the ids to the callback for `page`
- [ ] 4.5 Add batches of 100 with progress, automatic continuation, and a button for browsers without JavaScript
- [ ] 4.6 Add the combined result message with limited, escaped failure reasons, and return to the list with its filter, quick search, sorting and page size
- [ ] 4.7 Test events per object, partial failure, missing objects, repeated submits, expired jobs, and refusal without administrator rights or token

## 5. Template and language

- [ ] 5.1 Update `system_persistabletable_display.html`: token, hidden filter and quick search fields, "all matching rows" checkbox with total, and a fixed name for the submit button
- [ ] 5.2 Give the header checkbox an id per table and check it with two tables on one page
- [ ] 5.3 Add the English language constants for confirmation, progress, result and errors

## 6. Users page

- [ ] 6.1 Build the users table in one function for both the list and the handling
- [ ] 6.2 Move bulk delete to an `object` action on `deleteUser()` and "mail selected" to a `page` action
- [ ] 6.3 Remove `system_users_delete_many_confirm()` and `delete_many_ok`, and update `UsersAdminTest.php`

## 7. Documentation and verification

- [ ] 7.1 Document the declaration, the controller call and the rule about administrators in the docblocks, and add the feature to the release notes
- [ ] 7.2 Run the full PHPUnit suite on PHP 8.4, and `php -l` on the changed files with every PHP version `main` supports
- [ ] 7.3 Test on a local site: Users delete with an administrator account in the selection, mail selected, and a test table with a `field` action and more than 100 matching rows
- [ ] 7.4 Test on a local site with the old template copy, with JavaScript off, and with a legacy `addWithSelectedActions()` table
