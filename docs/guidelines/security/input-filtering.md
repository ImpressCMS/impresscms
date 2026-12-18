---
topic: input-filtering
status: proposed
since: 2.0
summary: Validate every request value with icms_core_DataFilter::checkVar() or an explicit cast before use, and escape output with htmlSpecialChars().
applies_to:
  - "**/*.php"
---

## Rule
Read each request value once, validate it with `icms_core_DataFilter::checkVar()` (or `checkVarArray()`), or cast it to `int`, and work with the result only. Escape text for HTML output with `icms_core_DataFilter::htmlSpecialChars()` unless it goes into a template that escapes it.

## Do / Don't
- ✓ `$item_id = isset($_GET['item_id']) ? (int) $_GET['item_id'] : 0;`
- ✓ `$email = icms_core_DataFilter::checkVar($_POST['email'], 'email');`
- ✓ `echo icms_core_DataFilter::htmlSpecialChars($title);`
- ✗ `$sql = "... WHERE id = " . $_GET['id'];`
- ✗ `echo $_GET['q'];`

## Why
Current state on this branch (see "Counts in Why sections" in the README):

| Pattern | Occurrences | Files |
|---|---|---|
| direct `$_GET[`, `$_POST[`, `$_REQUEST[` | 684 | 100 |
| `icms_core_DataFilter::` | 399 | 72 |
| `icms_core_DataFilter::htmlSpecialChars(` | 83 | 18 |
| `(int) $_GET` / `$_POST` / `$_REQUEST` | 61 | 23 |
| `checkVar(` | 60 | 22 |
| `filter_input(` | 50 | 12 |

Many of the direct reads are immediately validated or cast, so the first number is not a count of vulnerabilities. It does show that there is no single pattern: casts, `checkVar()`, `filter_input()` and unfiltered reads all occur. `checkVar()` knows the types `url`, `email`, `ip`, `str`, `int`, `special`, `html` and `text`.

Options for the core team:
1. **`icms_core_DataFilter` everywhere** (this draft), with a cast allowed for integers.
2. **PHP's `filter_input()`** as the standard, which needs no ImpressCMS code but knows nothing of ImpressCMS's HTML handling.
