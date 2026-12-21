Changelog
=========

Unreleased (MBDI-1343):
- Fix the form unsubscribe action so it looks up the subscriber UID and calls the list unsubscribe endpoint.
- Add account-level unsubscribe via POST /subscribers/unsubscribe. Account level is the default for unsubscribe forms; list level remains available in form settings.
- If a list is set to add unsubscribers to the blacklist, list-level unsubscribe behaves like account-level for that address.

1.0.3: Increase in number of lists returned from 10 to 150.