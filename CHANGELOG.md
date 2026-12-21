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
- Editing a subscriber saves the changed fields, shows a success notice, and reloads the updated details. API rejections show the Mail Blaze error.
- Add to list explains an unreadable Mail Blaze response. Subscriber search requires an email address.
- Unsubscribe settings can renew lists on that tab. The unsubscribe form names the list, notes blacklist behaviour, and stays available for another address.
- Subscriber statuses use plain labels. Edit details includes Cancel. The unsubscribe button has a 44px minimum height.

1.0.3: Increase in number of lists returned from 10 to 150.
