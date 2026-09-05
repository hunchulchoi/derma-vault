# Runtime backend report

## Registration

- The public multipart registration actions are `admin_post_dv_register` and
  `admin_post_nopriv_dv_register`.
- The nonce action is `dv_register`. Expected identifier values are
  `business_registration` and `medical_license`; privacy consent is `1`.
- Evidence is accepted only as a server-verified upload: PDF, JPEG, or PNG,
  at most 10 MiB. It is written under a generated `evidence/<uuid-v4>` private
  object key before the pending member is created. A failed registration tries
  to remove the newly written object.
- The old JSON registration route retains a strict boolean WordPress REST nonce
  check but cannot create users or accept caller-supplied storage keys.
- Registration now requires an 8-character password and forwards it to
  `wp_insert_user` for WordPress to hash.

## Administration and content safety

- A `manage_options` menu lists members and renders a detail/review form.
  Approve/reject actions use `derma-vault-member-action`; the decrypted
  identifier is masked in the UI.
- Protected content uses the classic editor only (`show_in_rest` is false), is
  excluded from search, has no archive or rewrite route, and is not publicly
  queryable to prevent REST, feed/search, and direct-route enumeration.
- Admin field saves ignore autosaves and requests without the plugin form
  payload. Validation failures are surfaced as an admin settings error rather
  than aborting the post-save request.

## Protected material response wiring

- Plugin material lookup now supplies MIME type, download allowance, and
  viewer name/hospital. Publication windows use `PublicationPolicy`, including
  denial at the exact visibility-end instant.

## Verification

- Targeted container verification passed: 44 tests, 100 assertions, plus PHPCS
  for the runtime files changed by this task.
- A later full-suite run was blocked by a concurrent `LoginRateLimiterTest`
  failure outside this runtime scope; it did not run the global lint phase.
