---
topic: security-tokens
status: proposed
since: 2.0
summary: Every request that changes data must carry a security token and be rejected unless icms::$security->check() succeeds.
applies_to:
  - "**/*.php"
  - "**/*.html"
---

## Rule
Every request that changes data (a POST, or any action link that changes something) carries a security token, and the code that handles it stops unless `icms::$security->check()` returns true. Forms get the token from the form classes (see `forms`); other requests get it from `icms::$security->getTokenHTML()` or `createToken()`.

## Do / Don't
- ✓ Checking the token first:
  ```php
  if (!icms::$security->check()) {
      redirect_header('index.php', 3, implode('<br />', icms::$security->getErrors()));
  }
  ```
- ✓ `echo icms::$security->getTokenHTML();` inside a hand-written form in a template
- ✗ Deleting or saving data on a plain `GET` link such as `?op=delete&id=5` without a token
- ✗ Checking the token after the data was changed

## Why
Current state on this branch (see "Counts in Why sections" in the README):

| Pattern | Occurrences | Files |
|---|---|---|
| `icms::$security->check(` | 57 | 21 |
| `icms::$security->getErrors(` | 56 | 20 |
| `getTokenHTML(` | 27 | 18 |
| `createToken(` | 7 | 6 |

Without a token, a page on another site can make a logged-in administrator's browser submit a change (cross-site request forgery). `check()` validates the token from the request against the session and, by default, clears it so that it cannot be used twice. Note that `icms_form_Base` only adds a token when its `$addtoken` argument is true; see the topic `forms`.

Open point: whether delete links in admin listings should always go through a confirmation form (which carries a token), rather than adding tokens to links.
