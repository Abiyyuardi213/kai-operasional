#!/usr/bin/env python3
"""
Parser for DJKA GAPEKA 2026 Daftar Waktu (DW) PDF into structured JSON.
Uses word bounding-box coordinates (PyMuPDF) so column extraction is deterministic
across both Intercity and Barang pages.
"""

import argparse
import json
import re
import sys
from collections import defaultdict

import fitz

HEADER_RE = re.compile(
    r"^KA\s+(\S+)\s+\((.+?)\)\s+(?:Relasi|Lintas\s+Pelayanan)\s+([A-Z0-9]+)\s*-\s*([A-Z0-9]+)",
    re.IGNORECASE,
)
STATION_CODE_RE = re.compile(r"^(.+?)\s*\(([A-Z0-9]{2,6})\)\s*$")
TIME_RE = re.compile(r"^\d{2}:\d{2}:\d{2}$")


def group_words_by_row(words, y_tolerance=3.0):
    """Group PyMuPDF word tuples into horizontal rows sorted top-to-bottom."""
    sorted_words = sorted(words, key=lambda w: (w[1], w[0]))
    rows = []
    for w in sorted_words:
        x0, y0, x1, y1, text = w[0], w[1], w[2], w[3], w[4]
        if not rows or abs(y0 - rows[-1]["y"]) > y_tolerance:
            rows.append({"y": y0, "words": [(x0, text)]})
        else:
            rows[-1]["words"].append((x0, text))
    for r in rows:
        r["words"].sort(key=lambda item: item[0])
    return rows


def parse_time_to_seconds(t_str):
    if not t_str or not TIME_RE.match(t_str):
        return None
    h, m, s = map(int, t_str.split(":"))
    return h * 3600 + m * 60 + s


def parse_gapeka_pdf(pdf_path, max_pages=None):
    doc = fitz.open(pdf_path)
    total_pages = len(doc)

    # Detect where Buku DW Intercity and Buku DW Barang start/end
    # Default known boundaries for KP-DJKA 116 Tahun 2026:
    # Lampiran II starts ~52, Lampiran III starts ~1674, Barang Daftar Isi ~1515
    barang_start_page = None
    lampiran3_page = None
    for idx in range(total_pages):
        txt = doc[idx].get_text()
        upper = txt.upper()
        if "LAMPIRAN III" in upper and "BUKU DUKUNGAN SARANA" in upper:
            lampiran3_page = idx + 1
            break
        if idx > 1400 and "DAFTAR ISI" in upper and "BARANG" in upper and barang_start_page is None:
            barang_start_page = idx + 1

    end_page = lampiran3_page - 1 if lampiran3_page else total_pages
    if max_pages:
        end_page = min(end_page, max_pages)

    trains = []
    stations_map = {}
    current_train = None
    last_time_sec = None
    current_day_offset = 0

    for page_idx in range(51, end_page):  # 0-based: start from p.52
        page_num = page_idx + 1
        category = "BARANG" if (barang_start_page and page_num >= barang_start_page) else "INTERCITY"

        words = doc[page_idx].get_text("words")
        rows = group_words_by_row(words)

        for row in rows:
            row_text = " ".join(t for _, t in row["words"]).strip()

            # Check for new train header: "KA 1 (Anggrek) Relasi SBI - GMR"
            header_match = HEADER_RE.match(row_text)
            if header_match:
                if current_train and current_train["schedules"]:
                    trains.append(current_train)

                train_number = header_match.group(1).strip()
                train_name = header_match.group(2).strip()
                origin_code = header_match.group(3).strip().upper()
                dest_code = header_match.group(4).strip().upper()

                current_train = {
                    "train_number": train_number,
                    "train_name": train_name,
                    "category": category,
                    "origin_code": origin_code,
                    "destination_code": dest_code,
                    "relation": f"{origin_code} - {dest_code}",
                    "schedules": [],
                }
                last_time_sec = None
                current_day_offset = 0
                continue

            if not current_train:
                continue

            # Bucket words by column X-coordinate
            col_no = []
            col_station = []
            col_speed = []
            col_arr = []
            col_dep = []
            col_note = []

            for x, text in row["words"]:
                if x < 70:
                    col_no.append(text)
                elif x < 210:
                    col_station.append(text)
                elif x < 260:
                    col_speed.append(text)
                elif x < 308:
                    col_arr.append(text)
                elif x < 355:
                    col_dep.append(text)
                else:
                    col_note.append(text)

            no_str = "".join(col_no).strip()
            if not no_str.isdigit():
                continue

            stop_order = int(no_str)
            station_raw = " ".join(col_station).strip()
            st_match = STATION_CODE_RE.match(station_raw)
            if not st_match:
                continue

            station_name = st_match.group(1).strip()
            station_code = st_match.group(2).strip().upper()

            speed_str = "".join(col_speed).strip()
            max_speed = int(speed_str) if speed_str.isdigit() else None

            arr_raw = " ".join(col_arr).strip()
            dep_raw = " ".join(col_dep).strip()
            note_raw = " ".join(col_note).strip() or None

            is_pass_through = arr_raw.lower() == "ls" or dep_raw.lower() == "ls"
            arrival_time = arr_raw if TIME_RE.match(arr_raw) else None
            departure_time = dep_raw if TIME_RE.match(dep_raw) else None

            # Track cross-midnight (day_offset)
            ref_sec = parse_time_to_seconds(arrival_time) or parse_time_to_seconds(departure_time)
            if ref_sec is not None:
                if last_time_sec is not None and ref_sec < last_time_sec - 3600:
                    current_day_offset += 1
                last_time_sec = ref_sec

            stations_map[station_code] = station_name

            current_train["schedules"].append({
                "stop_order": stop_order,
                "station_code": station_code,
                "station_name": station_name,
                "max_speed_kmh": max_speed,
                "arrival_time": arrival_time,
                "departure_time": departure_time,
                "is_pass_through": is_pass_through,
                "day_offset": current_day_offset,
                "crossing_note": note_raw,
            })

    if current_train and current_train["schedules"]:
        trains.append(current_train)

    return {
        "decree_number": "KP-DJKA 116 Tahun 2026",
        "effective_date": "2026-12-01",
        "stations": [{"code": k, "name": v} for k, v in sorted(stations_map.items())],
        "trains": trains,
    }


def main():
    parser = argparse.ArgumentParser(description="Parse GAPEKA 2026 PDF into JSON")
    parser.add_argument("pdf_path", help="Path to gapeka2026.pdf")
    parser.add_argument("--output", "-o", required=True, help="Output JSON path")
    parser.add_argument("--max-pages", type=int, default=None, help="Limit pages for testing")
    args = parser.parse_args()

    result = parse_gapeka_pdf(args.pdf_path, max_pages=args.max_pages)
    with open(args.output, "w", encoding="utf-8") as f:
        json.dump(result, f, ensure_ascii=False)

    summary = {
        "stations_count": len(result["stations"]),
        "trains_count": len(result["trains"]),
        "schedules_count": sum(len(t["schedules"]) for t in result["trains"]),
        "intercity_count": sum(1 for t in result["trains"] if t["category"] == "INTERCITY"),
        "barang_count": sum(1 for t in result["trains"] if t["category"] == "BARANG"),
    }
    print(json.dumps(summary))


if __name__ == "__main__":
    main()
