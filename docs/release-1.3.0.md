# Mail Blaze for WP 1.3.0 release

Do not run these publish steps until Stephan gives an explicit go-ahead. This document does not tag, create a GitHub release, merge to master, or change the support article download link.

## Updater choice

The public GitHub mirror `https://github.com/mailblaze/mailblaze-wp` is the update source. The plugin bundles YahnisElsts Plugin Update Checker 5.7 and points it at that repository. Release assets are enabled with the regex `/^mailblaze-wp\.zip$/i`.

Canonical slug and ZIP:

- Plugin slug: `mailblaze-wp`
- Main file: `mailblaze-wp.php`
- Release asset: `mailblaze-wp.zip`
- ZIP top-level folder: `mailblaze-wp/`

Current customer installs from `https://github.com/mailblaze/mailblaze-wp/archive/refs/heads/master.zip` unpack to `mailblaze-wp-master/`. The checker binds to the running plugin file, so WordPress still matches that basename for update notices. Plugin Update Checker also renames the unpacked update folder to the installed directory, so a one-click update can replace files inside `mailblaze-wp-master/`. A fresh upload of `mailblaze-wp.zip` installs `mailblaze-wp/`.

## One-time manual install

Sites on 1.2.3 or older do not contain the updater. They need one manual install of `mailblaze-wp.zip`:

1. Download `mailblaze-wp.zip` from the GitHub release after it is published.
2. In WP Admin, deactivate Mail Blaze for WP.
3. If the current folder is `mailblaze-wp-master`, delete that plugin folder after deactivation so WordPress does not keep two copies.
4. Upload `mailblaze-wp.zip` and activate it. The folder should be `mailblaze-wp`.
5. Confirm settings, forms, and the API key are still present.

After 1.3.0 is active, later versions arrive through WordPress plugin updates. The native auto-update toggle applies, including on Multisite network plugin screens.

Older sandbox copies that still use `mailblaze-for-wp.php` also need this manual install. Current master already uses `mailblaze-wp.php`.

## Build the ZIP

From the plugin repository root:

```bash
bash scripts/build-release-zip.sh dist/mailblaze-wp.zip
```

The script writes `mailblaze-wp/mailblaze-wp.php` and excludes `.git`, `tests/`, `scripts/`, `docs/`, dotfiles, `bitbucket-pipelines.yml`, and other ZIP files.

## Publish steps (wait for go-ahead)

Run these only after Stephan approves publishing, the 1.3.0 feature work is on master, and the version strings are 1.3.0.

```bash
# On master, after the release commit is present:
git checkout master
git pull origin master
git tag -a v1.3.0 -m "Mail Blaze for WP 1.3.0"
git push origin v1.3.0

# Mirror the tag to the public GitHub repository, then create the release.
# Use the existing GitHub credentials. Do not print tokens.
git push github v1.3.0

bash scripts/build-release-zip.sh /tmp/mailblaze-wp.zip

gh release create v1.3.0 /tmp/mailblaze-wp.zip \
  --repo mailblaze/mailblaze-wp \
  --title "Mail Blaze for WP 1.3.0" \
  --notes "$(cat <<'EOF'
Mail Blaze for WP 1.3.0

- Fixed form unsubscribe and made account-level unsubscribe the default.
- Added WP Admin Mail Blaze → Subscribers.
- Added the [mb4wp_unsubscribe] shortcode with configurable confirmation and abuse protection.
- Added automatic updates from this GitHub release.
- If a list adds unsubscribers to the blacklist, list-level unsubscribe behaves like account-level for that address.

Sites on 1.2.3 or older need one manual install of mailblaze-wp.zip. After that, updates arrive inside WordPress.
EOF
)"
```

Confirm the release asset is named `mailblaze-wp.zip` and that the ZIP top-level folder is `mailblaze-wp/`.

Updating the support article download link is a separate step and also waits for Stephan's go-ahead.

## Release notes

Mail Blaze for WP 1.3.0

- Fixed the form unsubscribe action and made account-level unsubscribe the default. List-level unsubscribe remains available in form settings.
- Added the WP Admin Mail Blaze → Subscribers screen.
- Added the `[mb4wp_unsubscribe]` shortcode with configurable confirmation and abuse protection.
- Added automatic plugin updates.
- If a list is set to add unsubscribers to the blacklist, a list-level unsubscribe behaves like an account-level unsubscribe for that address.
- Sites on 1.2.3 or older need one manual ZIP install to gain automatic updates. After that, updates arrive inside WordPress.
