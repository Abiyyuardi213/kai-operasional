#!/usr/bin/env python3
"""
Pre-compute curved railway paths between consecutive station pairs using
the OSM Java railway network (public/geojson/rail_java.geojson).
"""

import argparse
import heapq
import json
import math
from collections import defaultdict


def haversine_m(lat1, lon1, lat2, lon2):
    r = 6371000.0
    p1, p2 = math.radians(lat1), math.radians(lat2)
    dp = math.radians(lat2 - lat1)
    dl = math.radians(lon2 - lon1)
    a = math.sin(dp / 2) ** 2 + math.cos(p1) * math.cos(p2) * math.sin(dl / 2) ** 2
    return 2 * r * math.atan2(math.sqrt(a), math.sqrt(1 - a))


def build_graph(geojson_path):
    with open(geojson_path, "r", encoding="utf-8") as f:
        gj = json.load(f)

    # Quantize nodes to ~11m grid (4 decimal places) so touching OSM ways merge cleanly
    adj = defaultdict(dict)
    node_coords = {}

    def node_id(lon, lat):
        key = (round(lat, 4), round(lon, 4))
        if key not in node_coords:
            node_coords[key] = (lat, lon)
        return key

    for feat in gj.get("features", []):
        geom = feat.get("geometry", {})
        if geom.get("type") != "LineString":
            continue
        coords = geom.get("coordinates", [])
        for i in range(len(coords) - 1):
            lon1, lat1 = coords[i]
            lon2, lat2 = coords[i + 1]
            u = node_id(lon1, lat1)
            v = node_id(lon2, lat2)
            if u == v:
                continue
            d = haversine_m(node_coords[u][0], node_coords[u][1], node_coords[v][0], node_coords[v][1])
            if v not in adj[u] or d < adj[u][v]:
                adj[u][v] = d
                adj[v][u] = d

    return adj, node_coords


def build_spatial_index(node_coords, cell_size=0.02):
    grid = defaultdict(list)
    for key, (lat, lon) in node_coords.items():
        grid[(int(lat / cell_size), int(lon / cell_size))].append(key)
    return grid, cell_size


def nearest_node(lat, lon, node_coords, grid, cell_size=0.02, max_dist_m=1500.0):
    cx, cy = int(lat / cell_size), int(lon / cell_size)
    best_key = None
    best_dist = max_dist_m
    for dx in (-1, 0, 1):
        for dy in (-1, 0, 1):
            for key in grid.get((cx + dx, cy + dy), []):
                nlat, nlon = node_coords[key]
                d = haversine_m(lat, lon, nlat, nlon)
                if d < best_dist:
                    best_dist = d
                    best_key = key
    return best_key


def astar(adj, node_coords, start, goal, max_ratio=2.5):
    if start == goal:
        return [start]

    slat, slon = node_coords[start]
    glat, glon = node_coords[goal]
    direct_dist = max(haversine_m(slat, slon, glat, glon), 100.0)
    max_allowed = max(direct_dist * max_ratio, 5000.0)

    pq = [(direct_dist, 0.0, start)]
    came_from = {}
    g_score = {start: 0.0}
    visited = set()

    while pq:
        _, g, curr = heapq.heappop(pq)
        if curr == goal:
            path = [curr]
            while curr in came_from:
                curr = came_from[curr]
                path.append(curr)
            path.reverse()
            return path

        if curr in visited:
            continue
        visited.add(curr)

        if g > max_allowed:
            continue

        for nxt, w in adj[curr].items():
            if nxt in visited:
                continue
            ng = g + w
            if ng < g_score.get(nxt, float("inf")):
                g_score[nxt] = ng
                came_from[nxt] = curr
                nlat, nlon = node_coords[nxt]
                h = haversine_m(nlat, nlon, glat, glon)
                heapq.heappush(pq, (ng + h, ng, nxt))

    return None


def simplify_polyline(points, min_step_m=80.0):
    if len(points) <= 2:
        return points
    out = [points[0]]
    for pt in points[1:-1]:
        if haversine_m(out[-1][0], out[-1][1], pt[0], pt[1]) >= min_step_m:
            out.append(pt)
    out.append(points[-1])
    return out


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument("--geojson", required=True)
    parser.add_argument("--input", required=True)
    parser.add_argument("--output", required=True)
    args = parser.parse_args()

    adj, node_coords = build_graph(args.geojson)
    grid, cell_size = build_spatial_index(node_coords)

    with open(args.input, "r", encoding="utf-8") as f:
        payload = json.load(f)

    stations = payload["stations"]
    pairs = payload["pairs"]

    station_nodes = {}
    for code, st in stations.items():
        station_nodes[code] = nearest_node(st["lat"], st["lng"], node_coords, grid, cell_size)

    paths = {}
    snapped_count = 0

    for pair in pairs:
        a, b = pair[0], pair[1]
        key = f"{a}-{b}"
        rev_key = f"{b}-{a}"
        if key in paths or rev_key in paths:
            continue

        na = station_nodes.get(a)
        nb = station_nodes.get(b)
        if na and nb:
            node_path = astar(adj, node_coords, na, nb)
            if node_path and len(node_path) >= 2:
                pts = [[round(node_coords[n][0], 5), round(node_coords[n][1], 5)] for n in node_path]
                pts = simplify_polyline(pts, min_step_m=80.0)
                paths[key] = pts
                snapped_count += 1
                continue

        # Fallback: straight line between station coords
        sa, sb = stations[a], stations[b]
        paths[key] = [[round(sa["lat"], 5), round(sa["lng"], 5)], [round(sb["lat"], 5), round(sb["lng"], 5)]]

    with open(args.output, "w", encoding="utf-8") as f:
        json.dump(paths, f, ensure_ascii=False)

    print(json.dumps({"total_pairs": len(paths), "snapped_to_rail": snapped_count}))


if __name__ == "__main__":
    main()
