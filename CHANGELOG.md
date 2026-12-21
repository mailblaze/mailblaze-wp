Changelog
=========

1.3.0:
- Fix the form unsubscribe action and make account-level unsubscribe the default. List-level unsubscribe remains available in form settings.
- Add Mail Blaze → Subscribers in WP Admin to look up an address, show per-list status, unsubscribe at account or list level, add to a list, and edit name and custom fields.
- Add the [mb4wp_unsubscribe] shortcode with configurable confirmation. Instant unsubscribe is the default. Nonce, honeypot, and per-IP and per-email rate limits stay on.
- Add Mail Blaze → Settings → Unsubscribe for default mode, lists, confirmation, messages, and redirect.
- Add automatic plugin updates from GitHub releases of mailblaze/mailblaze-wp.
- If a list is set to add unsubscribers to the blacklist, list-level unsubscribe behaves like account-level for that address.
- Sites on 1.2.3 or older need one manual ZIP install to gain automatic updates. After that, updates arrive inside WordPress.

1.0.3: Increase in number of lists returned from 10 to 150.
