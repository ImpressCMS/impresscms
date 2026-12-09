## Context

See proposal.md for the motivation and specs/ipf-display-formatters/spec.md for the behaviour.

On `main`:

- **Entity classes:** `Icms\Ipf\Entity extends Icms\Core\Entity`. `Ipf\Entity::getVar($key, $format = 's')` (around line 763) has untyped parameters. It switches on the data type and then on the format, and returns escaped or formatted values. `Core\Entity::getVar(string $key, string $format = 's')` is typed and is the base for non-IPF objects.
- **Callers of `getVar($key)` with the default format:**
  - `Ipf\Entity::toArray()`, for every field;
  - `Ipf\View\Table`, for a column without a custom value method, except the identifier column, which shows the view link;
  - `Ipf\View\Single`, for every row.
- **Module overrides:** content, imblogging, news, leteam and imbuilding (`Object`, `Field`, `Module`) override `getVar()` with a field list and `call_user_func(array($this, $key))`.

2.1 must stay PHP 7.4 compatible.

## Goals / Non-Goals

**Goals:**
- One method per field that needs a special display, and no list to maintain.
- Works everywhere IPF already displays values, without touching views.
- No behaviour change for entities without formatters.

**Non-Goals:**
- Formatters in `Icms\Core\Entity`. Non-IPF objects are out of scope, and changing the typed core method is not needed.
- Formatters for other formats (edit, preview).
- Declaring formatters in the field definition (`initVar(..., formatter: ...)`). That may come with P20 (`defineFields()`).
- Generating formatters in imbuilding.

## Decisions

### The method name: `format` plus the StudlyCase field name
`'format' . str_replace('_', '', ucwords($key, '_'))`, so `content_status` gives `formatContentStatus`. The prefix keeps formatters apart from IPF's own methods and from existing module methods named after fields (`content_status()`), so adopting formatters never changes a method that already exists. PHP method names are case-insensitive, so the capitalisation only serves readability.

*Alternative:* call a method named after the field, as the modules do now. Rejected: it collides with entity methods (`id()`, `summary()`, `hierarchy_path`-related helpers), and existing modules would change behaviour without opting in.

*Alternative:* `format_<key>()`. Rejected: StudlyCase matches the other IPF method names (`getViewItemLink`, `userCanEdit`).

### Lookup at the top of `Ipf\Entity::getVar()`
The check runs before the data-type switch. It only runs when the format is `s` or `show` and the key is a declared field. The result of `method_exists()` is cached in a static array keyed by class and field, so each pair is checked once per request.

A subclass that overrides `getVar()` runs its own code first. When it calls `parent::getVar()`, formatters apply. Existing overrides therefore keep working.

### The formatter gets the raw value
The formatter receives `$this->vars[$key]['value']`, the same value as format `n`. This makes formatters easy to test, and the formatter does not need to call `getVar($key, 'e')` to read its own field. The return value is passed through unchanged, because a formatter usually produces HTML: links, icons, labels. Escaping user input is up to the formatter. The guideline shows `htmlspecialchars` where a formatter outputs stored text.

### Re-entrancy guard per object and field
A protected array `$this->formatting[$key] = true` is set while `format<Key>()` runs and cleared in a `finally` block. While the flag is set, `getVar($key, 's')` skips the formatter and returns the default display. This lets a formatter wrap the default display, for example to add a CSS class, without recursing. Other fields' formatters still apply.

### No changes to views
Table, Single and `toArray()` already call `getVar($key)` with the default format, so they pick formatters up. A column with a custom value method keeps it, because the table checks that method before calling `getVar()`.

## Risks / Trade-offs

- **Risk:** a module already has a method called `format<Key>()` for another purpose, which would now be called for display.
  - **Mitigation:** content, imblogging, news, leteam, downloads, events, simplecart, iforum and imbuilding were searched. None has an entity with such a method; simplecart's `formatMoney()` and `formatCurrency()` live on non-entity classes. Document the naming in the changelog.
- **Risk:** a formatter returns unescaped user input.
  - **Mitigation:** this is the same responsibility the current overrides have. The guideline and the docblock call it out.
- **Risk:** formatter results in `toArray()` are now HTML where a template expected plain text.
  - **Mitigation:** this happens only for fields a module chooses to format. It is the same as with today's overrides.
- **Trade-off:** `method_exists()` on each display call.
  - **Mitigation:** cached per class and field, so it costs about one array lookup per call.

## Migration Plan

- No database changes.
- Module adoption (content 2.0.0, separate repository):
  1. Rename `content_pid()`, `content_status()`, `content_visibility()`, `content_tags()` and `content_subs()` to `formatContentPid($value)`, `formatContentStatus($value)` and so on, and use `$value` instead of `$this->getVar($key, 'e')`.
  2. Remove the `getVar()` override.
  3. `content_uid()` goes away with `add-ipf-owner-helpers`.
  4. When `content_status` and `content_visibility` become enum fields (`add-ipf-enum-fields`), their formatters can go as well, unless the module wants icons.
- Rollback: revert the change. Modules that adopted formatters need ImpressCMS 2.1 with this change, declared through `add-module-core-requirement`.
