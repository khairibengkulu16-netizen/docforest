"""Unduh semua data mentah (sekali jalan, hasil di-cache di ml/data/raw).

Sumber:
- GBIF            : titik kemunculan satwa (https://www.gbif.org)
- geoBoundaries   : batas provinsi & kabupaten Indonesia (CC-BY 4.0)
- OpenStreetMap   : permukiman (place=city/town/village) & kawasan konservasi (Overpass API)
- Open-Meteo      : elevasi (Copernicus DEM 90 m)
- NASA POWER      : klimatologi curah hujan bulanan (PRECTOTCORR, mm/hari)

Jalankan: ml/.venv/bin/python ml/fetch_data.py
"""
import json
import subprocess
import time
from pathlib import Path

import requests

RAW = Path(__file__).parent / "data" / "raw"
RAW.mkdir(parents=True, exist_ok=True)

BBOX = (95.0, -6.2, 106.2, 6.2)  # lon_min, lat_min, lon_max, lat_max (Pulau Sumatra)
SUMATRA_WKT = "POLYGON((95 6.2,106.2 6.2,106.2 -6.2,95 -6.2,95 6.2))"
SPECIES = {
    "gajah": "Elephas maximus",
    "harimau": "Panthera tigris",
    "beruang": "Helarctos malayanus",
    "tapir": "Tapirus indicus",
    "orangutan": "Pongo abelii",
}
UA = {"User-Agent": "spatio-thesis/1.0"}


def get(url, **kw):
    for attempt in range(5):
        try:
            r = requests.get(url, headers=UA, timeout=300, **kw)
            if r.status_code == 429 or r.status_code >= 500:
                raise requests.HTTPError(r.status_code)
            r.raise_for_status()
            return r
        except Exception as e:  # noqa: BLE001
            wait = 5 * (attempt + 1)
            print(f"  retry {url[:60]} ({e}), tunggu {wait}s")
            time.sleep(wait)
    raise RuntimeError(f"gagal: {url}")


def cached(name):
    p = RAW / name
    if p.exists():
        print(f"[cache] {name}")
        return None
    return p


def fetch_gbif():
    p = cached("gbif.json")
    if not p:
        return
    out = []
    for key, sci in SPECIES.items():
        taxon = get("https://api.gbif.org/v1/species/match", params={"name": sci}).json()["usageKey"]
        offset = 0
        while True:
            page = get("https://api.gbif.org/v1/occurrence/search", params={
                "taxonKey": taxon, "geometry": SUMATRA_WKT, "hasCoordinate": "true",
                "hasGeospatialIssue": "false", "occurrenceStatus": "PRESENT",
                "limit": 300, "offset": offset,
            }).json()
            for r in page["results"]:
                out.append({
                    "gbif_id": r["key"], "species": key, "scientific_name": r.get("scientificName"),
                    "lat": r["decimalLatitude"], "lng": r["decimalLongitude"],
                    "year": r.get("year"), "month": r.get("month"), "day": r.get("day"),
                    "uncertainty_m": r.get("coordinateUncertaintyInMeters"),
                    "basis": r.get("basisOfRecord"), "dataset": r.get("datasetName"),
                    "locality": r.get("locality"),
                })
            offset += 300
            if page["endOfRecords"]:
                break
        print(f"GBIF {key}: total kumulatif {len(out)}")
    p.write_text(json.dumps(out))


def fetch_boundaries():
    for level in ("ADM1", "ADM2"):
        p = cached(f"idn_{level.lower()}.geojson")
        if not p:
            continue
        meta = get(f"https://www.geoboundaries.org/api/current/gbOpen/IDN/{level}/").json()
        p.write_bytes(get(meta["simplifiedGeometryGeoJSON"]).content)
        print(f"geoBoundaries {level} ok")


def overpass(query, name):
    p = cached(name)
    if not p:
        return
    # ponytail: lewat curl sistem karena LibreSSL Python 3.9 macOS ditolak handshake TLS overpass-api.de
    subprocess.run(["curl", "-sfS", "--retry", "3", "-A", UA["User-Agent"], "--max-time", "900",
                    "--data-urlencode", f"data={query}", "-o", str(p),
                    "https://overpass-api.de/api/interpreter"], check=True)
    print(f"Overpass {name}: {len(json.loads(p.read_text())['elements'])} elemen")


def fetch_osm():
    s, w, n, e = BBOX[1], BBOX[0], BBOX[3], BBOX[2]
    overpass(f'[out:json][timeout:300];node["place"~"^(city|town|village)$"]({s},{w},{n},{e});out;', "osm_places.json")
    overpass(
        f'[out:json][timeout:300];(relation["boundary"="national_park"]({s},{w},{n},{e});'
        f'way["boundary"="national_park"]({s},{w},{n},{e});'
        f'relation["boundary"="protected_area"]["protect_class"~"^(1a|1b|2|4)$"]({s},{w},{n},{e}););out geom;',
        "osm_protected.json",
    )


def fetch_rainfall():
    """NASA POWER klimatologi regional, maks 10x10 derajat per permintaan -> dibagi 4 kotak."""
    p = cached("power_rain.json")
    if not p:
        return
    boxes = [(95, -6.2, 100.6, 0), (100.6, -6.2, 106.2, 0), (95, 0, 100.6, 6.2), (100.6, 0, 106.2, 6.2)]
    feats = []
    for lo1, la1, lo2, la2 in boxes:
        r = get("https://power.larc.nasa.gov/api/temporal/climatology/regional", params={
            "latitude-min": la1, "latitude-max": la2, "longitude-min": lo1, "longitude-max": lo2,
            "parameters": "PRECTOTCORR", "community": "AG", "format": "JSON",
        }).json()
        feats += r["features"]
        print(f"NASA POWER kotak {lo1},{la1}: {len(r['features'])} titik")
    p.write_text(json.dumps(feats))


if __name__ == "__main__":
    fetch_gbif()
    fetch_boundaries()
    fetch_osm()
    fetch_rainfall()
    print("Selesai. Elevasi diambil di build_grid (butuh titik grid).")
