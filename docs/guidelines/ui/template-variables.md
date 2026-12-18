---
topic: template-variables
status: proposed
since: 2.0
summary: Assign template data on $icmsTpl and use the icms_* template variables such as <{$icms_url}>; the xoops_* names are legacy aliases.
applies_to:
  - "**/*.php"
  - "**/*.html"
---

## Rule
In PHP, assign template data with `$icmsTpl`. In templates, use the `icms_*` variables (`icms_url`, `icms_rootpath`, `icms_langcode`, `icms_charset`, `icms_version`, `icms_upload_url`) instead of their `xoops_*` aliases.

## Do / Don't
- ✓ `$icmsTpl->assign('news_items', $items);`
- ✓ `<a href="<{$icms_url}>/modules/news/">`
- ✗ `$xoopsTpl->assign('news_items', $items);`
- ✗ `<a href="<{$xoops_url}>/modules/news/">`

## Why
Current state on this branch (see "Counts in Why sections" in the README):

| Pattern | Occurrences | Files |
|---|---|---|
| `$icmsTpl` in PHP | 132 | 10 |
| `$xoopsTpl` in PHP | 112 | 19 |
| `icms_*` variables in templates | 258 | 28 |
| `xoops_*` variables in templates | 141 | 41 |
| `<{$icms_url}>` / `<{$xoops_url}>` | 44 / 90 | 8 / 37 |

`$icmsTpl` and `$xoopsTpl` are the same object (`header.php` sets `$xoopsTpl = $icmsTpl = &$xoTheme->template`), and `icms_view_Tpl` assigns every `xoops_*` variable with the same value as its `icms_*` counterpart. Nothing breaks when the old names are used, which is why both survive. The aliases exist for XOOPS themes and modules, so removing them would break third-party code; the proposal is to stop adding new uses, which is what `legacy-allowed` means for the old names.

Not covered here, and possibly a separate topic: the block variables that the theme receives (`xoops_lblocks`, `xoops_rblocks`, `xoBlocks` and others), which only exist under their XOOPS names.
