#!/usr/bin/env python3
"""
Bulk Wikimedia Commons coin downloader with dedupe + JSON export.

Modes:
1) Name list mode:
   python scripts/download_commons_images.py --input scripts/coins_to_fetch.txt --target 1200

2) Auto mode (period-focused query generation):
   python scripts/download_commons_images.py --auto --start-year 1600 --end-year 2025 --target 1200

Notes:
- Uses Wikimedia Commons API only (no Google scraping).
- Downloads only entries that include license metadata. You must still manually verify licensing.
- Enforces uniqueness by Commons file title and SHA256 content hash.
- Exports metadata CSV and project-ready JSON.
"""

import argparse
import csv
import hashlib
import json
import os
import random
import re
import time
from html import unescape

import requests

try:
    from PIL import Image
    PIL_AVAILABLE = True
except Exception:
    PIL_AVAILABLE = False

API_URL = "https://commons.wikimedia.org/w/api.php"
ALLOWED_EXTENSIONS = {".jpg", ".jpeg", ".png", ".webp", ".tif", ".tiff"}
COIN_HINT_WORDS = (
    "coin", "coins", "rupee", "paisa", "dinar", "dirham", "penny", "cent", "franc",
    "lira", "dollar", "ducat", "stater", "reales", "maravedis", "numismatic", "obverse", "reverse"
)
HEADERS = {
    "User-Agent": "myProjectCoinDownloader/2.1 (license-aware-coin-ingestion)"
}

COUNTRIES = [
    "India", "United Kingdom", "France", "Germany", "Spain", "Portugal", "Italy", "Netherlands",
    "Belgium", "Sweden", "Norway", "Denmark", "Russia", "Poland", "Austria", "Hungary",
    "Turkey", "Iran", "Iraq", "Egypt", "Morocco", "Algeria", "Tunisia", "Ethiopia",
    "United States", "Canada", "Mexico", "Brazil", "Argentina", "Chile", "Peru", "Colombia",
    "China", "Japan", "Korea", "Thailand", "Vietnam", "Indonesia", "Philippines", "Malaysia",
    "Australia", "New Zealand", "South Africa"
]

MATERIALS = ["silver", "gold", "copper", "bronze", "nickel"]
DENOMS = ["coin", "rupee", "penny", "dollar", "cent", "franc", "lira", "yen", "stater", "ducat"]


def safe_filename(name):
    name = re.sub(r"[^A-Za-z0-9\-_()\. ]+", "_", str(name).strip())
    return re.sub(r"\s+", "_", name)


def strip_html(text):
    if not text:
        return ""
    text = re.sub(r"<[^>]+>", " ", str(text))
    return re.sub(r"\s+", " ", unescape(text)).strip()


def fetch_json(params, max_retries=6, retry_delay=1.2):
    for attempt in range(1, max_retries + 1):
        try:
            resp = requests.get(API_URL, params=params, headers=HEADERS, timeout=30)
            if resp.status_code == 429:
                raise requests.HTTPError("429", response=resp)
            resp.raise_for_status()
            return resp.json()
        except Exception as ex:
            if attempt == max_retries:
                raise
            sleep_for = retry_delay * attempt
            print(f"retry {attempt}/{max_retries} after error: {ex}; sleeping {sleep_for:.1f}s")
            time.sleep(sleep_for)
    return {}


def search_files(query, max_results=10):
    params = {
        "action": "query",
        "list": "search",
        "srsearch": query,
        "srnamespace": "6",
        "srwhat": "text",
        "srlimit": str(max_results),
        "format": "json",
    }
    data = fetch_json(params)
    return [x.get("title") for x in data.get("query", {}).get("search", []) if x.get("title")]


def get_imageinfo(title):
    params = {
        "action": "query",
        "titles": title,
        "prop": "imageinfo",
        "iiprop": "url|extmetadata",
        "format": "json",
    }
    data = fetch_json(params)
    pages = data.get("query", {}).get("pages", {})
    for p in pages.values():
        info = p.get("imageinfo", [None])[0]
        if not info:
            continue
        meta = info.get("extmetadata", {})
        return {
            "file_title": p.get("title", title),
            "url": info.get("url"),
            "license": strip_html(meta.get("LicenseShortName", {}).get("value", "")),
            "artist": strip_html(meta.get("Artist", {}).get("value", "")),
            "credit": strip_html(meta.get("Credit", {}).get("value", "")),
            "description": strip_html(meta.get("ImageDescription", {}).get("value", "")),
        }
    return None


def download_file(url, out_path):
    resp = requests.get(url, stream=True, headers=HEADERS, timeout=45)
    resp.raise_for_status()
    with open(out_path, "wb") as f:
        for chunk in resp.iter_content(8192):
            if chunk:
                f.write(chunk)


def sha256_of_file(path):
    h = hashlib.sha256()
    with open(path, "rb") as f:
        for chunk in iter(lambda: f.read(65536), b""):
            h.update(chunk)
    return h.hexdigest()


def resize_image(path, max_width):
    if not PIL_AVAILABLE or not max_width:
        return
    try:
        img = Image.open(path)
        w, h = img.size
        if w <= max_width:
            return
        new_h = int((max_width / float(w)) * h)
        img = img.resize((max_width, new_h), Image.LANCZOS)
        img.save(path)
    except Exception as ex:
        print("Resize warning:", path, ex)


def year_from_text(*parts):
    text = " ".join([p for p in parts if p])
    match = re.search(r"\b(1[6-9][0-9]{2}|20[0-2][0-9]|2025)\b", text)
    return match.group(0) if match else ""


def build_auto_queries(start_year, end_year, target):
    years = list(range(start_year, end_year + 1, 5))
    queries = []
    for country in COUNTRIES:
        for year in years:
            denom = random.choice(DENOMS)
            material = random.choice(MATERIALS)
            queries.append(f'"{country}" {year} {material} {denom}')
            queries.append(f'"{country}" {year} coin obverse reverse')

    random.shuffle(queries)
    # extra pool to improve hit-rate
    extra = []
    for year in years:
        extra.append(f"{year} coin obverse")
        extra.append(f"{year} silver coin")
    random.shuffle(extra)
    queries.extend(extra)
    return queries[: max(target * 3, 2500)]


def read_input_names(input_file):
    names = []
    with open(input_file, "r", encoding="utf-8") as fh:
        for line in fh:
            line = line.strip()
            if line:
                names.append(line)
    return names


def ensure_dirs():
    base = os.path.abspath(os.path.join(os.path.dirname(__file__), ".."))
    out_dir = os.path.join(base, "images", "uploads")
    data_dir = os.path.join(base, "data")
    os.makedirs(out_dir, exist_ok=True)
    os.makedirs(data_dir, exist_ok=True)
    return out_dir, data_dir


def is_coin_like(*parts):
    text = " ".join([str(p or "").lower() for p in parts])
    return any(word in text for word in COIN_HINT_WORDS)


def pick_first_valid(title_candidates, start_year, end_year):
    for title in title_candidates:
        ext = os.path.splitext(title)[1].lower()
        if ext not in ALLOWED_EXTENSIONS:
            continue
        if not is_coin_like(title):
            continue
        info = None
        try:
            info = get_imageinfo(title)
        except Exception as ex:
            print("imageinfo warning:", title, ex)
        if not info:
            continue
        if not info.get("url"):
            continue
        if not info.get("license"):
            continue
        if not is_coin_like(info.get("file_title"), info.get("description")):
            continue
        year_guess = year_from_text(info.get("file_title"), info.get("description"))
        if year_guess:
            y = int(year_guess)
            if y < start_year or y > end_year:
                continue
        return info
    return None


def to_coin_entry(row):
    title_clean = re.sub(r"^File:", "", row.get("file_title", "")).strip()
    title_clean = os.path.splitext(title_clean)[0].replace("_", " ")
    return {
        "name": row.get("coin_name") or title_clean,
        "period": f"{row.get('year', '1600')} - {row.get('year', '1600')}",
        "country": row.get("country", "Unknown"),
        "origin": row.get("country", "Unknown"),
        "material": row.get("material", "Unknown"),
        "year": row.get("year", "Unknown"),
        "description": row.get("description") or "Historical coin image sourced from Wikimedia Commons.",
        "image": os.path.basename(row.get("local_path", "")),
        "significance": f"License: {row.get('license', 'Unknown')}"
    }


def run(args):
    out_dir, data_dir = ensure_dirs()
    csv_path = os.path.join(out_dir, "downloaded_images_metadata.csv")
    json_out = os.path.join(data_dir, "generated_coins_1600_2025.json")

    title_seen = set()
    hash_seen = set()
    records = []

    if args.input:
        seed_queries = read_input_names(args.input)
        print(f"Loaded {len(seed_queries)} names from input file.")
    else:
        seed_queries = build_auto_queries(args.start_year, args.end_year, args.target)
        print(f"Auto mode generated {len(seed_queries)} period-focused queries.")

    for idx, query in enumerate(seed_queries, 1):
        if len(records) >= args.target:
            break

        print(f"[{idx}/{len(seed_queries)}] query: {query}")
        try:
            titles = search_files(query, max_results=args.search_results)
        except Exception as ex:
            print("search warning:", ex)
            time.sleep(args.delay)
            continue

        info = pick_first_valid(titles, args.start_year, args.end_year)
        if not info:
            time.sleep(args.delay)
            continue

        if info["file_title"] in title_seen:
            time.sleep(args.delay)
            continue

        ext = os.path.splitext(info["url"].split("?")[0])[1] or ".jpg"
        coin_name = re.sub(r"^File:", "", info["file_title"])
        out_name = safe_filename(os.path.splitext(coin_name)[0]) + ext
        out_path = os.path.join(out_dir, out_name)

        if os.path.exists(out_path) and not args.overwrite:
            file_hash = sha256_of_file(out_path)
        else:
            try:
                download_file(info["url"], out_path)
                if args.resize:
                    resize_image(out_path, args.resize)
                file_hash = sha256_of_file(out_path)
            except Exception as ex:
                print("download warning:", info["url"], ex)
                if os.path.exists(out_path):
                    try:
                        os.remove(out_path)
                    except Exception:
                        pass
                time.sleep(args.delay)
                continue

        if file_hash in hash_seen:
            # exact duplicate binary image; keep first only
            if os.path.exists(out_path) and args.remove_binary_duplicates:
                try:
                    os.remove(out_path)
                except Exception:
                    pass
            time.sleep(args.delay)
            continue

        title_seen.add(info["file_title"])
        hash_seen.add(file_hash)
        year = year_from_text(info.get("file_title"), info.get("description"))

        rec = {
            "coin_name": query if args.input else os.path.splitext(coin_name)[0].replace("_", " "),
            "file_title": info["file_title"],
            "file_url": info["url"],
            "license": info["license"],
            "artist": info.get("artist", ""),
            "description": info.get("description", ""),
            "local_path": out_path,
            "sha256": file_hash,
            "year": year,
            "country": "Unknown",
            "material": "Unknown",
        }
        records.append(rec)
        print(f"accepted: {len(records)}/{args.target} -> {info['file_title']}")
        time.sleep(args.delay)

    with open(csv_path, "w", newline="", encoding="utf-8") as fh:
        writer = csv.writer(fh)
        writer.writerow([
            "coin_name", "file_title", "file_url", "license", "artist", "description",
            "local_path", "sha256", "year", "country", "material"
        ])
        for r in records:
            writer.writerow([
                r["coin_name"], r["file_title"], r["file_url"], r["license"], r["artist"], r["description"],
                r["local_path"], r["sha256"], r["year"], r["country"], r["material"]
            ])

    coin_json = [to_coin_entry(r) for r in records]
    with open(json_out, "w", encoding="utf-8") as fh:
        json.dump(coin_json, fh, ensure_ascii=False, indent=2)

    print("Done")
    print("Downloaded unique images:", len(records))
    print("CSV:", csv_path)
    print("Generated JSON:", json_out)


def parse_args():
    parser = argparse.ArgumentParser(description="Bulk coin image downloader from Wikimedia Commons")
    parser.add_argument("--input", help="Input file with one coin query/name per line")
    parser.add_argument("--auto", action="store_true", help="Auto-generate period-focused queries")
    parser.add_argument("--start-year", type=int, default=1600, help="Start year filter")
    parser.add_argument("--end-year", type=int, default=2025, help="End year filter")
    parser.add_argument("--target", type=int, default=1200, help="Target unique images")
    parser.add_argument("--search-results", type=int, default=10, help="Max search hits per query")
    parser.add_argument("--delay", type=float, default=0.6, help="Delay between requests")
    parser.add_argument("--resize", type=int, default=800, help="Resize max width (0 to skip)")
    parser.add_argument("--overwrite", action="store_true", help="Overwrite existing files")
    parser.add_argument("--remove-binary-duplicates", action="store_true", default=True, help="Delete duplicate files by SHA256")
    args = parser.parse_args()

    if not args.input and not args.auto:
        parser.error("Use either --input <file> or --auto")
    if args.start_year > args.end_year:
        parser.error("--start-year must be <= --end-year")
    return args


if __name__ == "__main__":
    run(parse_args())
