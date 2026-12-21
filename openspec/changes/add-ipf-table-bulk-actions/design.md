## Context

See proposal.md for the motivation. The facts that shape the approach:

- `Table::addWithSelectedActions($actions)` adds a `checked` column and a `key => label` list. The template posts `op=with_selected_actions`, `selected_action` and `selected_icms_persistableobjects[]` to the current URL, without a security token.
- `Table::render()` reads the filter, quick search, sorting and paging from the request and cookies, and builds the criteria in the same method. The filter is kept in cookies; the quick search is not.
- `Message::confirm()` renders an array value as radio buttons, so it cannot carry a list of ids.
- `Handler::delete()` and `Handler::insert()` run events per object. `Handler::updateAll()` is plain SQL without events.
- Themes can have their own copy of `system_persistabletable_display.html`. Changes to the core template do not reach those copies.
- Admin pages build their table after `icms_cp_header()`, while handling a request needs redirects before any output.

## Goals / Non-Goals

**Goals:**
- One declaration on the table drives both the display and the execution.
- A page needs only a few lines: declare the actions, and call the controller for the bulk operations.
- The server never relies on what the template sends, other than ids and an action name that it validates.

**Non-Goals:**
- A hook for rights per object. A module that needs one puts the rule in its own action, as the Users page does.
- Remembering a selection across pages.
- Adding token checks to `handleObjectDeletion()`. That is a separate change.

## Decisions

### 1. Declaration with `Table::enableBulkActions(array $actions)`

```php
$table->enableBulkActions(array(
	'delete'  => array('type' => 'delete', 'scope' => 'all'),
	'online'  => array('type' => 'field', 'label' => _ONLINE, 'field' => 'online_status', 'value' => 1),
	'archive' => array('type' => 'object', 'label' => _ARCHIVE, 'callback' => $callable, 'confirm' => true),
	'mail'    => array('type' => 'page', 'label' => _MAIL, 'callback' => $callable),
));
```

| Key | Meaning | Default |
|---|---|---|
| `type` | `delete`, `field`, `object` or `page` | required |
| `label` | text in the list | required, except for `delete` |
| `confirm` | ask for confirmation | `false`; always `true` for `delete` and for reach `all` |
| `scope` | `page`, or `all` to also allow all matching rows | `page` |
| `field`, `value` | for `field` | required there |
| `callback` | `object`: receives one object, returns `true` or a reason. `page`: receives the validated ids and renders its own page | required there |

Each definition becomes a small value object, `Icms\Ipf\BulkAction`, which validates itself. A second call replaces the definitions and does not add a second checkbox column.

`page` actions run without confirmation or batches: they only open a page, and that page protects its own submit. They support only reach `page`.

*Alternatives:* extending `addWithSelectedActions()` with array values. Rejected, because the same call would then sometimes mean "the module handles it" and sometimes "the core handles it".

### 2. Handling with `Controller::handleBulkActions($table)`

```php
case 'with_selected_actions':
case 'bulk_action_run':
	$controller = new \Icms\Ipf\Controller($handler);
	$controller->handleBulkActions(getTable($handler));
	break;
```

The page builds its table in a function used for both the list and the handling, so there is one declaration. The controller checks that the user is an administrator of the handler's module, whatever the page itself checks. It uses the same operation names for every module and keeps `fct` for system pages.

*Alternative:* let the table handle the request inside `render()`. Rejected, because output has already started by then.

### 3. The criteria come from one place

The filter and quick search part of `render()` moves to a protected method that is used by both `render()` and a new `getMatchingIds()`. The base criteria given to the constructor always apply, also to selected ids, so an id outside the table is dropped.

The core template sends the active filter and quick search as hidden fields in the action form, because the quick search is not stored anywhere. The second filter value is checked against the options the handler offers.

`Handler` gets `getIds($criteria)`, which selects only the key column. Loading thousands of complete objects just to count them would waste memory.

### 4. The selection is fixed in the session as a job

When a request is accepted, the ids are resolved once and stored in the session as a job, under a random key: handler class, action name, remaining ids, processed count, failures, return URL and expiry time. The confirmation form contains only the key and a token.

This means that:
- exactly the confirmed objects are processed, even if the data changes;
- changing a field that is part of the filter does not shift later batches;
- the size of the confirmation form does not depend on the number of objects, so `max_input_vars` plays no part there.

A job can be used only with the same handler and a still declared action. It expires with the token lifetime and is removed when finished. The return URL is built by the server and must be on the same site.

*Alternative:* hidden id fields plus re-running the filter on confirmation. Rejected for the reasons above.

### 5. A missing token leads to confirmation

The core template adds a token to the action form when bulk actions are enabled. If it is missing or invalid, the controller shows the confirmation page, which always has its own token and does not come from the theme template. So older template copies keep working, and a forged request never executes anything.

*Alternative:* put the token in the caption of the checkbox column, which PHP generates. It works in every template, but hides a security field in a table header.

### 6. Batches

One request processes up to 100 objects. Ids are removed from the job, and the session is stored, before each object is processed. An interruption therefore skips at most the object being processed and never repeats one. The next batch is a form with the job key and a fresh token, submitted by script, with a visible button when JavaScript is off.

### 7. Failures

`delete` and `field` report `getHtmlErrors()` of the object; `object` actions report the returned reason, which is escaped. At most 20 reasons are stored and shown, followed by the number of other failures. For a `field` action, an object that already has the value counts as processed without being saved.

### 8. Users page

- `delete` becomes an `object` action that calls the existing `deleteUser()`, which refuses members of the Administrators group.
- `mail` becomes a `page` action that opens the existing mail form.
- Both have reach `page`. "Mail all matching" keeps its own button, because it uses the filter of that page.
- `system_users_delete_many_confirm()` and the `delete_many_ok` operation are removed.

### 9. Template and header checkbox

The id of the header checkbox gets the table id as a suffix. `icms_checkall()` already limits itself to a given form. In the "With selected" block, the submit button gets a fixed name. The "all matching rows" checkbox appears only when at least one action allows it, and shows the total number of matches.

## Risks / Trade-offs

- [A mistake with "all matching rows" affects many objects] → Off by default, set per action, and always confirmed with the number of objects.
- [Moving the criteria code out of `render()` can change existing tables] → First add tests for the current criteria, then move the code without changing it.
- [A very large selection makes the session large] → Only integer ids are stored: about 1 MB for 100,000 objects at most. A job is removed when it finishes or expires.
- [The page posts more than `max_input_vars` ids with "show all"] → The confirmation shows the number of objects received. For large sets "all matching rows" is the right choice.
- [Two administrators process the same objects] → Objects that no longer exist are reported as failed.
- [Someone gives an action a too broad effect for a limited administrator] → By choice, every module administrator can use every declared action. Rules such as the one for administrator accounts belong in the module's own action, and the documentation says so.

## Migration Plan

1. Merge ImpressCMS/impresscms#1841, then start a separate branch from `main`.
2. The system module must be updated after the upgrade, so the new template is loaded. Until then, the old template works through the confirmation page.
3. Modules move when they want to. Rollback is a revert: there are no database changes.
