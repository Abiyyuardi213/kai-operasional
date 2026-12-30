#!/usr/bin/env python3
"""
Fetch Java Island railway stations and main rail tracks from OpenStreetMap Overpass API.
Saves:
  1. public/geojson/rail_java.geojson (mainline railway tracks for Leaflet)
  2. storage/app/private/osm_stations_java.json (OSM station coordinates for DB matching)
"""

import json
import os
import urllib.parse
import urllib.request

OVERPASS_URL = "https://overpass-api.de/api/interpreter"
JAVA_BBOX = "-8.8,105.0,-5.8,114.6"


def query_overpass(ql_query: str) -> dict:
    data = urllib.parse.urlencode({"data": ql_query}).encode("utf-8")
    req = urllib.request.Request(
        OVERPASS_URL,
        data=data,
        headers={"User-Agent": "KAI-Operasional-Gapeka-System/1.0"},
    )
    with urllib.request.urlopen(req, timeout=120) as resp:
        return json.loads(resp.read().decode("utf-8"))


def fetch_stations(out_json: str) -> int:
    ql = f"""
    [out:json][timeout:60];
    (
      node["railway"~"^(station|halt)$"]({JAVA_BBOX});
      way["railway"~"^(station|halt)$"]({JAVA_BBOX});
    );
    out center;
    """
    res = query_overpass(ql)
    stations = []
    for el in res.get("elements", []):
        tags = el.get("tags", {})
        name = tags.get("name")
        if not name:
            continue
        lat = el.get("lat") or el.get("center", {}).get("lat")
        lon = el.get("lon") or el.get("center", {}).get("lon")
        if lat is None or lon is None:
            continue
        stations.append({
            "name": name,
            "ref": tags.get("ref") or tags.get("uic_ref") or tags.get("railway:ref"),
            "lat": round(float(lat), 7),
            "lon": round(float(lon), 7),
        })

    os.makedirs(os.path.dirname(out_json), exist_ok=True)
    with open(out_json, "w", encoding="utf-8") as f:
        json.dump(stations, f, ensure_ascii=False)
    return len(stations)


def simplify_coords(coords, step=2):
    """Keep first, last, and every Nth point to keep GeoJSON lightweight for browser."""
    if len(coords) <= 4:
        return coords
    simplified = coords[::step]
    if simplified[-1] != coords[-1]:
        simplified.append(coords[-1])
    return simplified


def fetch_railways(out_geojson: str) -> int:
    ql = f"""
    [out:json][timeout:90];
    (
      way["railway"="rail"]["service"!~"yard|siding|spur|crossover"]({JAVA_BBOX});
    );
    out geom;
    """
    res = query_overpass(ql)
    features = []
    for el in res.get("elements", []):
        if el.get("type") != "way" or "geometry" not in el:
            continue
        coords = [[round(pt["lon"], 5), round(pt["lat"], 5)] for pt in el["geometry"]]
        if len(coords) < 2:
            continue
        coords = simplify_coords(coords, step=2)
        tags = el.get("tags", {})
        features.append({
            "type": "Feature",
            "properties": {
                "name": tags.get("name", ""),
                "usage": tags.get("usage", "main"),
            },
            "geometry": {
                "type": "LineString",
                "coordinates": coords,
            },
        })

    geojson = {
        "type": "FeatureCollection",
        "features": features,
    }
    os.makedirs(os.path.dirname(out_geojson), exist_ok=True)
    with open(out_geojson, "w", encoding="utf-8") as f:
        json.dump(geojson, f, ensure_ascii=False)
    return len(features)


if __name__ == "__main__":
    base = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
    st_path = os.path.join(base, "storage", "app", "private", "osm_stations_java.json")
    rail_path = os.path.join(base, "public", "geojson", "rail_java.geojson")

    st_count = fetch_stations(st_path)
    rail_count = fetch_railways(rail_path)
    print(json.dumps({"osm_stations": st_count, "rail_segments": rail_count}))
