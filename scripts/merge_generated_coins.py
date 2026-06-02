#!/usr/bin/env python3
"""
Merge generated coins into `data/world_coins_verified.json`.

Usage:
    python scripts/merge_generated_coins.py --target data/world_coins_verified.json --source data/generated_coins_1600_2025.json

Behavior:
- Adds missing metadata fields required by existing dataset shape.
- Deduplicates against existing records by (name + year + image).
- Keeps existing records unchanged.
"""

import argparse
import json
import os


def load_json(path):
    with open(path, "r", encoding="utf-8") as fh:
        return json.load(fh)


def save_json(path, data):
    with open(path, "w", encoding="utf-8") as fh:
        json.dump(data, fh, ensure_ascii=False, indent=2)


def normalize_record(item):
    name = str(item.get("name", "")).strip()
    year = str(item.get("year", "")).strip()
    image = str(item.get("image", "")).strip()

    return {
        "name": name or "Unknown Coin",
        "period": item.get("period", "1600-2025"),
        "country": item.get("country", "Unknown"),
        "origin": item.get("origin", item.get("country", "Unknown")),
        "material": item.get("material", "Unknown"),
        "year": year or "Unknown",
        "value": item.get("value", "Collector dependent"),
        "description": item.get("description", "Historical coin entry generated from Wikimedia Commons metadata."),
        "significance": item.get("significance", "Generated dataset entry"),
        "image": image,
        "source_name": item.get("source_name", "Wikimedia Commons"),
        "source_url": item.get("source_url", "https://commons.wikimedia.org"),
        "source_ref_id": item.get("source_ref_id", f"GEN-{abs(hash((name, year, image))) % 10**10}"),
        "data_quality": item.get("data_quality", "generated_commons")
    }


def key_of(item):
    return (
        str(item.get("name", "")).strip().lower(),
        str(item.get("year", "")).strip().lower(),
        str(item.get("image", "")).strip().lower(),
    )


def main(target_path, source_path):
    if not os.path.exists(target_path):
        raise FileNotFoundError(f"Target file not found: {target_path}")
    if not os.path.exists(source_path):
        raise FileNotFoundError(f"Source file not found: {source_path}")

    target = load_json(target_path)
    source = load_json(source_path)

    if not isinstance(target, list):
        raise ValueError("Target JSON must be an array.")
    if not isinstance(source, list):
        raise ValueError("Source JSON must be an array.")

    existing_keys = {key_of(x) for x in target if isinstance(x, dict)}

    added = 0
    skipped = 0
    for raw in source:
        if not isinstance(raw, dict):
            skipped += 1
            continue
        item = normalize_record(raw)
        k = key_of(item)
        if k in existing_keys:
            skipped += 1
            continue
        target.append(item)
        existing_keys.add(k)
        added += 1

    save_json(target_path, target)
    print(f"Added: {added}")
    print(f"Skipped: {skipped}")
    print(f"Total in target: {len(target)}")


if __name__ == "__main__":
    parser = argparse.ArgumentParser()
    parser.add_argument("--target", default="data/world_coins_verified.json")
    parser.add_argument("--source", default="data/generated_coins_1600_2025.json")
    args = parser.parse_args()
    main(args.target, args.source)
