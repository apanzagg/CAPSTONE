"""Periksa kelompok buah dan duplikat piksel pada split uji BananaID."""

import argparse
from collections import Counter, defaultdict
from hashlib import sha256
import json
from pathlib import Path
import re

from PIL import Image

VIEWS = {"Left", "Right", "Top", "Bottom"}


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("dataset", type=Path, help="Folder foto asli BananaID")
    parser.add_argument("groups", type=Path, help="Berkas grup_uji.json dari run pelatihan")
    args = parser.parse_args()
    entries = json.loads(args.groups.read_text(encoding="utf-8"))
    held_out = set(entries)
    if not held_out or len(held_out) != len(entries):
        parser.error("Daftar kelompok uji kosong atau memuat kode ganda.")

    photos = Counter()
    views = defaultdict(list)
    fingerprints = {"uji": set(), "lain": set()}
    for photo in args.dataset.rglob("*"):
        if photo.suffix.lower() not in {".jpg", ".jpeg"} or not photo.is_file():
            continue
        match = re.fullmatch(r"(.+)_(Left|Right|Top|Bottom)_(\d+)", photo.stem, re.IGNORECASE)
        if not match:
            raise ValueError(f"Nama foto tidak sesuai pola BananaID: {photo.name}")
        prefix, view, number = match.groups()
        group = f"{prefix}_{number}"
        split = "uji" if group in held_out else "lain"
        photos[split] += 1
        views[group].append(view.title())
        with Image.open(photo) as image:
            rgb = image.convert("RGB")
            fingerprints[split].add((rgb.size, sha256(rgb.tobytes()).digest()))

    incomplete = [group for group in held_out if
                  len(views.get(group, [])) != 4 or set(views[group]) != VIEWS]
    overlap = fingerprints["uji"] & fingerprints["lain"]
    print(f"Foto uji: {photos['uji']}; foto di luar set uji: {photos['lain']}")
    print(f"Buah uji: {len(held_out)}; buah uji dengan sisi hilang/ganda: {len(incomplete)}")
    print(f"Citra RGB identik lintas kedua bagian: {len(overlap)}")
    if incomplete or overlap or not photos["lain"]:
        raise SystemExit(1)


if __name__ == "__main__":
    main()
