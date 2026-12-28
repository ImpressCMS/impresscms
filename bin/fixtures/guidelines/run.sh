#!/usr/bin/env bash
# Run bin/check-guidelines against the fixtures in this folder.
#
# valid/            must pass
# invalid/<case>/   must fail; expected.txt holds one line per expected problem
#                   (a substring of the message), and the number of reported
#                   problems must equal the number of lines.
#
# Usage: bin/fixtures/guidelines/run.sh   (set PHP=<php binary> to choose PHP)
set -u
cd "$(dirname "$0")/../../.." || exit 2
PHP="${PHP:-php}"
fixtures=bin/fixtures/guidelines
fail=0

if out=$("$PHP" bin/check-guidelines --path="$fixtures/valid" 2>&1); then
    echo "ok    valid"
else
    echo "FAIL  valid: expected no problems, got:"; echo "$out"; fail=1
fi

for dir in "$fixtures"/invalid/*/; do
    dir=${dir%/}
    case=${dir##*/}
    problems=$("$PHP" bin/check-guidelines --path="$dir" 2>&1 >/dev/null)
    status=$?
    reported=$(printf '%s' "$problems" | grep -c '')
    expected_count=$(grep -c '' "$dir/expected.txt")
    missing=""
    while IFS= read -r expected || [ -n "$expected" ]; do
        expected=${expected%$'\r'}
        grep -qF -- "$expected" <<<"$problems" || missing="$missing\n  missing: $expected"
    done < "$dir/expected.txt"

    if [ "$status" -ne 1 ]; then
        echo "FAIL  $case: exit code $status, expected 1"; fail=1
    elif [ -n "$missing" ] || [ "$reported" -ne "$expected_count" ]; then
        echo -e "FAIL  $case: expected $expected_count problem(s), got $reported:$missing"
        echo "$problems" | sed 's/^/  /'; fail=1
    else
        echo "ok    $case"
    fi
done

exit $fail
