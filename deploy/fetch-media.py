#!/usr/bin/env python3
"""
Download the photos listed in site/setup/content/initial.php from the owner's public Yandex Disk
folder and prepare web masters: EXIF orientation applied, converted to sRGB, long side ≤ 3000 px,
JPEG quality 88. Nothing else is changed (no crop, no retouch). Runs on the GitHub runner.

    php -r 'echo json_encode(require "site/setup/content/initial.php");' > initial.json
    pip install pillow pillow-heif
    python3 deploy/fetch-media.py initial.json out/
"""
import io
import json
import os
import sys
import time
import urllib.parse
import urllib.request

from PIL import Image, ImageCms, ImageOps
from pillow_heif import register_heif_opener

register_heif_opener()
API = 'https://cloud-api.yandex.net/v1/disk/public/resources/download'
LONG_SIDE = 3000
SRGB = ImageCms.createProfile('sRGB')


def get(url, attempts=4):
    for n in range(attempts):
        try:
            with urllib.request.urlopen(url, timeout=120) as r:
                return r.read()
        except Exception as e:  # network hiccup: retry with backoff
            if n == attempts - 1:
                raise
            print(f'  retry after {e}', flush=True)
            time.sleep(2 ** n * 3)


def master(raw):
    im = Image.open(io.BytesIO(raw))
    im = ImageOps.exif_transpose(im)
    icc = im.info.get('icc_profile')
    if im.mode not in ('RGB', 'L'):
        im = im.convert('RGB')
    if icc:
        src = ImageCms.ImageCmsProfile(io.BytesIO(icc))
        im = ImageCms.profileToProfile(im, src, SRGB, outputMode='RGB')
    im = im.convert('RGB')
    if max(im.size) > LONG_SIDE:
        im.thumbnail((LONG_SIDE, LONG_SIDE), Image.LANCZOS)
    out = io.BytesIO()
    im.save(out, 'JPEG', quality=88, optimize=True, progressive=True)
    return out.getvalue()


def main(manifest, out_dir):
    data = json.load(open(manifest, encoding='utf-8'))
    os.makedirs(out_dir, exist_ok=True)
    for key, (path, _credit) in data['photos'].items():
        target = os.path.join(out_dir, f'{key}.jpg')
        if os.path.exists(target):
            continue
        query = urllib.parse.urlencode({'public_key': data['public_key'], 'path': path})
        href = json.loads(get(f'{API}?{query}'))['href']
        raw = get(href)
        with open(target + '.tmp', 'wb') as f:
            f.write(master(raw))
        os.replace(target + '.tmp', target)
        print(f'{key}: {path} ({len(raw) // 1024} KB -> {os.path.getsize(target) // 1024} KB)', flush=True)


if __name__ == '__main__':
    main(sys.argv[1], sys.argv[2])
