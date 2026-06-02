#!/usr/bin/env python3
"""
Generate a list of coin names from project's `data/` JSON files where the coin image is missing
in `images/uploads/` (i.e., needs an image).

Outputs: `scripts/coins_to_fetch.txt` (one name per line).

Usage:
    python scripts\\generate_coins_list.py --out scripts\\coins_to_fetch.txt

Behavior:
- Scans all `.json` files inside the `data/` folder.
- Reads arrays or objects and extracts fields: `name`, `title`, `image` when present.
- If an entry has `image` and that file exists in `images/uploads/`, it is skipped.
- Otherwise the coin's `name` or `title` is written to the output list.

This helps prepare the input for `download_commons_images.py` or manual image sourcing.
"""

import json
import os
import argparse
import glob

DATA_DIR = os.path.abspath(os.path.join(os.path.dirname(__file__), '..', 'data'))
IMAGES_DIR = os.path.abspath(os.path.join(os.path.dirname(__file__), '..', 'images', 'uploads'))

KEYS_TO_CHECK = ['name', 'title', 'title_plain', 'coin_name']


def extract_names_from_obj(obj):
    names = []
    if isinstance(obj, dict):
        # If object has image field and name/title, check image presence
        image = obj.get('image') or obj.get('img') or obj.get('imageFile')
        name = None
        for k in KEYS_TO_CHECK:
            if obj.get(k):
                name = obj.get(k)
                break
        if name:
            names.append((name, image))
    return names


def extract_from_json(data):
    results = []
    if isinstance(data, list):
        for item in data:
            if isinstance(item, dict):
                image = item.get('image') or item.get('img') or item.get('imageFile')
                name = None
                for k in KEYS_TO_CHECK:
                    if item.get(k):
                        name = item.get(k)
                        break
                if name:
                    results.append((name, image))
    elif isinstance(data, dict):
        # If top-level object looks like a single coin
        image = data.get('image') or data.get('img') or data.get('imageFile')
        name = None
        for k in KEYS_TO_CHECK:
            if data.get(k):
                name = data.get(k)
                break
        if name:
            results.append((name, image))
    return results


def image_exists(image_field):
    if not image_field:
        return False
    # image_field may be a filename or a path
    basename = os.path.basename(image_field)
    candidate = os.path.join(IMAGES_DIR, basename)
    return os.path.exists(candidate)


def normalize_name(name):
    # simple cleanup
    return str(name).strip()


def main(out_path):
    json_files = glob.glob(os.path.join(DATA_DIR, '*.json'))
    missing = []
    seen = set()

    for jf in json_files:
        try:
            with open(jf, 'r', encoding='utf-8') as fh:
                txt = fh.read()
                data = json.loads(txt)
        except Exception:
            # skip files that are not valid JSON
            continue

        entries = extract_from_json(data)
        for name, image in entries:
            name = normalize_name(name)
            if not name or name in seen:
                continue
            seen.add(name)
            if image and image_exists(image):
                # already have image in project
                continue
            missing.append(name)

    # write to out file
    os.makedirs(os.path.dirname(out_path), exist_ok=True)
    with open(out_path, 'w', encoding='utf-8') as out:
        for n in missing:
            out.write(n + '\n')

    print(f'Found {len(missing)} coin names missing images. Wrote to: {out_path}')


if __name__ == '__main__':
    parser = argparse.ArgumentParser()
    parser.add_argument('--out', default=os.path.join(os.path.dirname(__file__), 'coins_to_fetch.txt'), help='Output file path')
    args = parser.parse_args()
    main(args.out)
