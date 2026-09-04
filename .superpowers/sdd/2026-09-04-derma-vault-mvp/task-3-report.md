# Task 3 Report: 가입 신청과 관리자 승인

## Delivered

- Added clinician registration with required consent, email, phone, identifier-type, and evidence-key validation. New members start in `pending` status.
- Added `IdentifierCipher`, which encrypts identifiers with `sodium_crypto_secretbox()` and a key derived from the WordPress salt; plaintext identifiers are not written to user metadata.
- Added approval and rejection status transitions, including a required rejection reason.
- Added an audit logger and `dbDelta()` migration for the membership audit table and schema-version option.
- Added the REST registration endpoint with a WordPress REST nonce gate and an admin adapter that requires both `manage_options` and an action nonce. The adapter derives the audit administrator ID from the authenticated user rather than request input.

## Test-first evidence

- Initial registration and approval test run: 5 errors because `RegistrationService` did not exist.
- REST nonce contract then failed because the route was not registered.
- Admin-attribution contract then failed because the adapter accepted a caller-provided administrator ID.
- Each failure was followed by the minimal implementation needed to satisfy the asserted behavior.

## Verification

- `composer test -- tests/Unit/Membership tests/Integration/MembershipApprovalTest.php && composer lint` in the Composer container: 11 tests / 19 assertions, pass; PHPCS clean.
- `bash scripts/verify-php.sh`: 13 tests / 32 assertions, pass; PHPCS clean.
- `git diff --check`: pass.

## Scope and concerns

- Verification used the repository's container workflow. It did not connect to or print values from the shared MariaDB `.env` configuration.
- Existing uncommitted changes in the MVP plan and design files were left untouched because they are outside Task 3.

## Review remediation: round 1

- Registration now accepts only the documented `medical-license` identifier type and normalizes valid Korean mobile numbers to digits before metadata storage; malformed numbers and unsupported types are rejected.
- The initial review workflow now permits approval or rejection only from `pending`. A rejection continues to require and persist its reason.
- Added an executable, repeatable migration test covering `dbDelta()` invocation and audit-schema version persistence across two runs.
- Audit persistence now happens before the status write and throws when the insert fails, so an audit failure leaves the member in `pending` rather than silently completing approval or rejection.

### Remediation verification

- Focused review suite: 13 tests / 27 assertions, pass; PHPCS clean.
- `bash scripts/verify-php.sh`: 19 tests / 44 assertions, pass; PHPCS clean.
- `git diff --check`: pass.

## Review remediation: round 2

- Added a regression test for `010abc12345678` and reject any phone input containing characters other than digits, whitespace, hyphens, or parentheses before normalization.
- Normalization now removes only those allowed formatting characters, then applies the Korean mobile-number rule.

### Round 2 verification

- Registration unit suite: 7 tests / 9 assertions, pass; PHPCS clean.
- `bash scripts/verify-php.sh`: 20 tests / 45 assertions, pass; PHPCS clean.
- `git diff --check`: pass.
