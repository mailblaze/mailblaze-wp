#!/usr/bin/env bash
# Build a clean WordPress plugin ZIP. Does not tag, publish, or upload.
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
SLUG="mailblaze-wp"
OUTPUT="${1:-$ROOT/dist/${SLUG}.zip}"

mkdir -p "$(dirname "$OUTPUT")"
rm -f "$OUTPUT"

python3 - "$ROOT" "$OUTPUT" "$SLUG" <<'PY'
import os
import sys
import zipfile

root, output, slug = sys.argv[1], sys.argv[2], sys.argv[3]

excluded_dir_names = {
    ".git",
    ".github",
    ".idea",
    "dist",
    "docs",
    "node_modules",
    "scripts",
    "tests",
    "__pycache__",
}
excluded_file_names = {
    ".DS_Store",
    ".gitattributes",
    ".gitignore",
    "Thumbs.db",
    "bitbucket-pipelines.yml",
    "package-lock.json",
}
required = (
    slug + "/mailblaze-wp.php",
    slug + "/readme.txt",
    slug + "/includes/update-checker.php",
    slug + "/includes/class-unsubscribe-shortcode.php",
    slug + "/includes/admin/class-admin-subscribers.php",
    slug + "/includes/views/subscribers.php",
    slug + "/includes/views/unsubscribe-settings.php",
    slug + "/assets/js/unsubscribe.js",
    slug + "/assets/js/subscribers-admin.js",
    slug + "/plugin-update-checker/plugin-update-checker.php",
    slug + "/plugin-update-checker/license.txt",
    slug + "/plugin-update-checker/load-v5p7.php",
)

names = []
with zipfile.ZipFile(output, "w", compression=zipfile.ZIP_DEFLATED) as archive:
    for dirpath, dirnames, filenames in os.walk(root):
        dirnames[:] = sorted(
            name for name in dirnames
            if name not in excluded_dir_names and not name.startswith(".")
        )
        for filename in sorted(filenames):
            if filename in excluded_file_names or filename.startswith(".") or filename.endswith(".zip") or filename.endswith(".swp"):
                continue
            full_path = os.path.join(dirpath, filename)
            relative = os.path.relpath(full_path, root).replace(os.sep, "/")
            if relative.split("/", 1)[0] in excluded_dir_names:
                continue
            arcname = slug + "/" + relative
            archive.write(full_path, arcname)
            names.append(arcname)

missing = [name for name in required if name not in names]
forbidden = [
    name for name in names
    if name.startswith(slug + "/tests/")
    or name.startswith(slug + "/scripts/")
    or name.startswith(slug + "/docs/")
    or name.endswith("/bitbucket-pipelines.yml")
    or "/.git/" in "/" + name + "/"
    or name.endswith(".zip")
]
if missing or forbidden:
    sys.stderr.write("zip is not a clean plugin build\n")
    for name in missing:
        sys.stderr.write("missing " + name + "\n")
    for name in forbidden:
        sys.stderr.write("forbidden " + name + "\n")
    sys.exit(1)

print(output)
PY
