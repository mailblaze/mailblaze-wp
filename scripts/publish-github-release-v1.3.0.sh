#!/usr/bin/env bash
# Publish GitHub Release v1.3.0 for the public mirror.
# Uses existing Bitbucket repository variables GITHUB_USERNAME and GITHUB_TOKEN.
# Builds mailblaze-wp.zip from f5dd4bb. Does not print credentials.
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
RELEASE_COMMIT="f5dd4bba3f74ab7351f78b709166b4b6687a6fbf"
TAG="v1.3.0"
ZIP_PATH="/tmp/mailblaze-wp.zip"

if [ -z "${GITHUB_USERNAME:-}" ] || [ -z "${GITHUB_TOKEN:-}" ]; then
  echo "GITHUB_USERNAME and GITHUB_TOKEN must be set" >&2
  exit 1
fi

git -C "$ROOT" fetch origin --tags
test "$(git -C "$ROOT" rev-parse "${TAG}^{commit}")" = "$RELEASE_COMMIT"

WORKDIR="$(mktemp -d)"
trap 'rm -rf "$WORKDIR"' EXIT
git clone --quiet "$ROOT" "$WORKDIR"
git -C "$WORKDIR" checkout --quiet --detach "$RELEASE_COMMIT"
bash "$WORKDIR/scripts/build-release-zip.sh" "$ZIP_PATH"
python3 - "$ZIP_PATH" <<'PY'
import sys, zipfile
zip_path = sys.argv[1]
with zipfile.ZipFile(zip_path) as archive:
    names = archive.namelist()
    if "mailblaze-wp/readme.txt" not in names:
        raise SystemExit("zip is missing mailblaze-wp/readme.txt")
    text = archive.read("mailblaze-wp/readme.txt").decode()
    if "Stable tag: 1.3.0" not in text:
        raise SystemExit("zip readme does not have Stable tag 1.3.0")
PY

if git -C "$ROOT" remote get-url github >/dev/null 2>&1; then
  git -C "$ROOT" remote set-url github "https://${GITHUB_USERNAME}:${GITHUB_TOKEN}@github.com/mailblaze/mailblaze-wp.git"
else
  git -C "$ROOT" remote add github "https://${GITHUB_USERNAME}:${GITHUB_TOKEN}@github.com/mailblaze/mailblaze-wp.git"
fi
git -C "$ROOT" push github "refs/tags/${TAG}"

python3 - "$ZIP_PATH" <<'PY'
import json, os, sys, urllib.error, urllib.request

token = os.environ["GITHUB_TOKEN"]
repo = "mailblaze/mailblaze-wp"
tag = "v1.3.0"
zip_path = sys.argv[1]
notes = """Mail Blaze for WP 1.3.0

- Fixed form unsubscribe and made account-level unsubscribe the default.
- Added WP Admin Mail Blaze → Subscribers.
- Added the [mb4wp_unsubscribe] shortcode with configurable confirmation and abuse protection.
- Added automatic updates from this GitHub release.
- If a list adds unsubscribers to the blacklist, list-level unsubscribe behaves like account-level for that address.

Sites on 1.2.3 or older need one manual install of mailblaze-wp.zip. After that, updates arrive inside WordPress.
"""

def request(method, url, data=None, content_type=None, allow_404=False):
    headers = {
        "Authorization": "Bearer " + token,
        "Accept": "application/vnd.github+json",
        "User-Agent": "mailblaze-plugin-wordpress-release",
        "X-GitHub-Api-Version": "2022-11-28",
    }
    if content_type:
        headers["Content-Type"] = content_type
    req = urllib.request.Request(url, data=data, headers=headers, method=method)
    try:
        with urllib.request.urlopen(req) as resp:
            body = resp.read()
            return resp.status, json.loads(body.decode()) if body else {}
    except urllib.error.HTTPError as err:
        if allow_404 and err.code == 404:
            return 404, {}
        detail = err.read().decode("utf-8", "replace")
        raise SystemExit("GitHub API %s %s failed: HTTP %s %s" % (method, url.split("?")[0], err.code, detail[:500]))

status, release = request(
    "GET",
    "https://api.github.com/repos/%s/releases/tags/%s" % (repo, tag),
    allow_404=True,
)
if status == 404:
    payload = json.dumps({
        "tag_name": tag,
        "target_commitish": "f5dd4bba3f74ab7351f78b709166b4b6687a6fbf",
        "name": "Mail Blaze for WP 1.3.0",
        "body": notes,
        "draft": False,
        "prerelease": False,
    }).encode()
    status, release = request(
        "POST",
        "https://api.github.com/repos/%s/releases" % repo,
        data=payload,
        content_type="application/json",
    )

assets = release.get("assets") or []
if any(asset.get("name") == "mailblaze-wp.zip" for asset in assets):
    print("release already has mailblaze-wp.zip:", release.get("html_url"))
    raise SystemExit(0)

upload_url = release["upload_url"].split("{", 1)[0] + "?name=mailblaze-wp.zip"
with open(zip_path, "rb") as fh:
    zip_bytes = fh.read()
status, asset = request(
    "POST",
    upload_url,
    data=zip_bytes,
    content_type="application/zip",
)
if asset.get("name") != "mailblaze-wp.zip":
    raise SystemExit("uploaded asset name was %s" % asset.get("name"))
print("published", release.get("html_url"))
print("asset", asset.get("browser_download_url"), "size", asset.get("size"))
PY
