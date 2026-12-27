---
topic: security-tokens
status: legacy-allowed
since: 2.0
summary: "Verify a security token on every request that changes state."
decisions: [https://github.com/ImpressCMS/impresscms/discussions/2]
---
## Rule
Verify a token. Reject the request when it fails.

## Do / Don't
- ✓ check the token
- ✗ skip the check

## Why
Fixture.
