#!/usr/bin/env bash
# On the GitHub runner: photos for the first fill (site/setup/content/initial.php) are downloaded
# from the owner's Yandex Disk, prepared by fetch-media.py and sent as incoming/media.tgz —
# only when the list of photos changed since the last upload (hash kept on the server).
#   deploy/send-media.sh <ssh host alias> <deploy base on the server>
set -euo pipefail
host="$1"; base="$2"
php -r 'echo json_encode(require "site/setup/content/initial.php");' > initial.json
hash="$(jq -cS '[.public_key, .photos]' initial.json | sha256sum | cut -c1-16)"
remote="$(ssh "$host" "cat '$base/shared/import/initial/.hash' 2>/dev/null || true")"
if [ "$hash" = "$remote" ]; then
	echo "Photos for the first fill are already on the server"
	exit 0
fi
python3 -m venv /tmp/media-venv
/tmp/media-venv/bin/pip install --quiet pillow pillow-heif
/tmp/media-venv/bin/python deploy/fetch-media.py initial.json media
echo "$hash" > media/.hash
tar -C media -czf media.tgz .
echo "Photos: $(ls media | grep -c '\.jpg$'), $(du -h media.tgz | cut -f1)"
ssh "$host" "mkdir -p '$base/incoming' && cat > '$base/incoming/media.tgz'" < media.tgz
rm -rf media media.tgz initial.json
