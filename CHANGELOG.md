Changelog
=========

Unreleased (MBDI-1344):
- Add Mail Blaze → Subscribers in WP Admin to look up an address, show per-list status, unsubscribe at account or list level, add to a list, and edit name and custom fields.

Unreleased (MBDI-1345):
- Add the [mb4wp_unsubscribe] shortcode. Account-level unsubscribe is the default; list-level mode is optional.
- Add Mail Blaze → Settings → Unsubscribe for default mode, lists, confirmation, messages, and redirect.
- Instant unsubscribe is the default. Email confirmation can be required in settings or with confirm="yes".
- Protect the shortcode with a nonce, honeypot, per-IP and per-email rate limits, and optional reCAPTCHA v3 keys from existing forms.

Unreleased (MBDI-1343):
- Fix the form unsubscribe action so it looks up the subscriber UID and calls the list unsubscribe endpoint.
- Add account-level unsubscribe via POST /subscribers/unsubscribe. Account level is the default for unsubscribe forms; list level remains available in form settings.
- If a list is set to add unsubscribers to the blacklist, list-level unsubscribe behaves like account-level for that address.

1.0.3: Increase in number of lists returned from 10 to 150.