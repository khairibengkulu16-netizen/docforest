"""Pipeline pemodelan risiko konflik manusia-satwa liar Sumatra (spasial-temporal).

Kerangka: Risiko = f(Bahaya, Keterpaparan)   (kerangka risiko UNDRR)
  - Bahaya (hazard)     : peluang kehadiran satwa per sel grid x bulan, dari model
                          presence-background (Random Forest + XGBoost, ensemble rata-rata)
                          dengan fitur lingkungan saja (elevasi, kemiringan, kawasan konservasi,
                          curah hujan bulanan, musim).
  - Keterpaparan        : kepadatan & kedekatan permukiman (OSM).
  - Skor risiko 0-100   : 100 * sqrt(bahaya * keterpaparan)  (rata-rata geometrik)
  - Zona                : Rendah 0-24, Sedang 25-49, Tinggi 50-74, Sangat Tinggi 75-100

Validasi: spatial block cross-validation (blok 1 derajat, GroupKFold 5) agar autokorelasi
spasial tidak membuat metrik terlalu optimistis.

Masukan : ml/data/raw/* (fetch_data.py) + ml/data/incidents_operator.csv (opsional, dari Laravel)
Keluaran: ml/output/{cells.csv, risk_scores.csv, incidents_gbif.csv, model_run.json, kabupaten.geojson}

Jalankan: ml/.venv/bin/python ml/train.py
"""
import json
import math
import time
from datetime import datetime, timezone
from pathlib import Path

import numpy as np
import pandas as pd
import requests
from scipy.spatial import cKDTree
from shapely import STRtree, contains_xy
from shapely.geometry import LineString, Point, mapping, shape
from shapely.ops import polygonize, unary_union
from sklearn.ensemble import RandomForestClassifier, RandomForestRegressor
from sklearn.inspection import permutation_importance
from sklearn.metrics import (accuracy_score, average_precision_score, balanced_accuracy_score,
                             f1_score, precision_score, recall_score, roc_auc_score, roc_curve)
from sklearn.model_selection import GroupKFold
from xgboost import XGBClassifier

BASE = Path(__file__).parent
RAW = BASE / "data" / "raw"
OUT = BASE / "output"
OUT.mkdir(exist_ok=True)
RNG = np.random.default_rng(42)

GRID = 0.1  # derajat (~11 km)
PROVINCES = {  # geoBoundaries (EN) -> nama resmi
    "Aceh": "Aceh", "North Sumatra": "Sumatera Utara", "West Sumatra": "Sumatera Barat",
    "Riau": "Riau", "Jambi": "Jambi", "South Sumatra": "Sumatera Selatan",
    "Bengkulu": "Bengkulu", "Lampung": "Lampung",
}
SPECIES = ["gajah", "harimau", "beruang", "tapir", "orangutan"]
HAZARD_FEATURES = ["elevasi", "kemiringan", "jarak_kawasan_km", "dalam_kawasan",
                   "curah_hujan_mm", "anomali_hujan_mm", "bulan_sin", "bulan_cos"]
FEATURE_LABELS = {
    "elevasi": "Elevasi", "kemiringan": "Kemiringan Lereng", "jarak_kawasan_km": "Jarak ke Hutan Konservasi",
    "dalam_kawasan": "Di Dalam Kawasan Konservasi", "curah_hujan_mm": "Curah Hujan (Musim)",
    "anomali_hujan_mm": "Anomali Curah Hujan", "bulan_sin": "Musim (Bulan)", "bulan_cos": "Musim (Bulan)",
    "jarak_permukiman_km": "Kedekatan Permukiman", "kepadatan_permukiman": "Kepadatan Permukiman",
}
DAYS = [31, 28.25, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31]


def km_xy(lng, lat):
    """Proyeksi equirectangular sederhana (cukup akurat di sekitar ekuator)."""
    return np.c_[np.asarray(lng) * 111.32, np.asarray(lat) * 110.57]


def log(msg):
    print(f"[{time.strftime('%H:%M:%S')}] {msg}", flush=True)


# ---------------------------------------------------------------- wilayah & grid
def load_regions():
    adm1 = json.loads((RAW / "idn_adm1.geojson").read_text())["features"]
    provs = {PROVINCES[f["properties"]["shapeName"]]: shape(f["geometry"]).buffer(0)
             for f in adm1 if f["properties"]["shapeName"] in PROVINCES}
    sumatra = unary_union(list(provs.values()))
    kabs = []
    for f in json.loads((RAW / "idn_adm2.geojson").read_text())["features"]:
        g = shape(f["geometry"]).buffer(0)
        rp = g.representative_point()
        prov = next((n for n, p in provs.items() if p.contains(rp)), None)
        if prov:
            kabs.append({"nama": f["properties"]["shapeName"], "provinsi": prov, "geom": g})
    return provs, sumatra, kabs


def build_grid(sumatra, kabs):
    minx, miny, maxx, maxy = sumatra.bounds
    xs = np.arange(math.floor(minx / GRID) * GRID + GRID / 2, maxx, GRID)
    ys = np.arange(math.floor(miny / GRID) * GRID + GRID / 2, maxy, GRID)
    gx, gy = np.meshgrid(xs, ys)
    gx, gy = gx.ravel(), gy.ravel()
    inside = contains_xy(sumatra, gx, gy)
    cells = pd.DataFrame({"lng": gx[inside].round(3), "lat": gy[inside].round(3)})
    tree = STRtree([k["geom"] for k in kabs])
    kab_idx = []
    for x, y in zip(cells.lng, cells.lat):
        hits = tree.query(Point(x, y), predicate="within")
        kab_idx.append(hits[0] if len(hits) else tree.nearest(Point(x, y)))
    cells["kabupaten"] = [kabs[i]["nama"] for i in kab_idx]
    cells["provinsi"] = [kabs[i]["provinsi"] for i in kab_idx]
    cells["cell_id"] = [f"{x:.2f}_{y:.2f}" for x, y in zip(cells.lng, cells.lat)]
    cells["luas_km2"] = (GRID * 111.32 * np.cos(np.radians(cells.lat)) * GRID * 110.57).round(1)
    return cells


def add_elevation(cells):
    cache = RAW / "elevation.json"
    known = json.loads(cache.read_text()) if cache.exists() else {}
    todo = [c for c in cells.cell_id if c not in known]
    for i in range(0, len(todo), 100):
        chunk = todo[i:i + 100]
        lng = ",".join(c.split("_")[0] for c in chunk)
        lat = ",".join(c.split("_")[1] for c in chunk)
        for attempt in range(6):
            r = requests.get("https://api.open-meteo.com/v1/elevation",
                             params={"latitude": lat, "longitude": lng}, timeout=60)
            if r.ok:
                break
            time.sleep(10 * (attempt + 1))
        r.raise_for_status()
        known.update(zip(chunk, r.json()["elevation"]))
        cache.write_text(json.dumps(known))
        time.sleep(0.3)
    cells["elevasi"] = cells.cell_id.map(known).astype(float).clip(lower=0)
    # kemiringan relatif: gradien elevasi ke tetangga grid (m/km)
    lookup = dict(zip(zip(cells.lng.round(2), cells.lat.round(2)), cells.elevasi))
    step_km = GRID * 111.0
    slopes = []
    for x, y, e in zip(cells.lng.round(2), cells.lat.round(2), cells.elevasi):
        nb = [lookup.get((round(x + dx, 2), round(y + dy, 2)))
              for dx, dy in ((GRID, 0), (-GRID, 0), (0, GRID), (0, -GRID))]
        nb = [v for v in nb if v is not None]
        slopes.append(max(abs(e - v) for v in nb) / step_km if nb else 0.0)
    cells["kemiringan"] = np.round(slopes, 2)
    return cells


# ---------------------------------------------------------------- kovariat
def load_settlements(sumatra):
    els = json.loads((RAW / "osm_places.json").read_text())["elements"]
    df = pd.DataFrame([{"lng": e["lon"], "lat": e["lat"], "place": e["tags"].get("place"),
                        "nama": e["tags"].get("name", "")} for e in els])
    df = df[contains_xy(sumatra, df.lng.values, df.lat.values)].reset_index(drop=True)
    df["bobot"] = df.place.map({"city": 10, "town": 3, "village": 1})
    return df


def load_protected(sumatra):
    polys = []
    for e in json.loads((RAW / "osm_protected.json").read_text())["elements"]:
        name = e.get("tags", {}).get("name", "")
        name = name if name[:1].isalpha() and name[:1].isupper() else "Kawasan konservasi"
        if e["type"] == "way":
            lines = [LineString([(p["lon"], p["lat"]) for p in e["geometry"]])]
        else:
            lines = [LineString([(p["lon"], p["lat"]) for p in m["geometry"]])
                     for m in e.get("members", []) if m.get("type") == "way" and m.get("role") != "inner"
                     and len(m.get("geometry", [])) > 1]
        geom = unary_union(list(polygonize(lines))) if lines else None
        if geom is not None and not geom.is_empty and geom.intersects(sumatra):
            polys.append((name, geom))
    return polys


def add_covariates(cells, settlements, protected):
    s_xy = km_xy(settlements.lng, settlements.lat)
    tree = cKDTree(s_xy)
    c_xy = km_xy(cells.lng, cells.lat)
    d, idx = tree.query(c_xy)
    cells["jarak_permukiman_km"] = d.round(2)
    cells["permukiman_terdekat"] = settlements.nama.values[idx]
    w = settlements.bobot.values
    cells["kepadatan_permukiman"] = [float(w[i].sum()) for i in tree.query_ball_point(c_xy, r=10)]

    geoms = [g for _, g in protected]
    names = [n for n, _ in protected]
    ptree = STRtree(geoms)
    dist, inside, pa_name = [], [], []
    for x, y in zip(cells.lng, cells.lat):
        p = Point(x, y)
        j = ptree.nearest(p)
        dd = geoms[j].distance(p) * 111.0
        dist.append(round(dd, 2))
        inside.append(int(dd == 0))
        pa_name.append(names[j])
    cells["jarak_kawasan_km"] = dist
    cells["dalam_kawasan"] = inside
    cells["kawasan_terdekat"] = pa_name
    return cells


def load_rain(cells):
    feats = json.loads((RAW / "power_rain.json").read_text())
    pts = np.array([f["geometry"]["coordinates"][:2] for f in feats])
    vals = np.array([[f["properties"]["parameter"]["PRECTOTCORR"][m] for m in
                      ("JAN", "FEB", "MAR", "APR", "MAY", "JUN", "JUL", "AUG", "SEP", "OCT", "NOV", "DEC")]
                     for f in feats])
    vals = vals * np.array(DAYS)  # mm/hari -> mm/bulan
    _, idx = cKDTree(pts).query(np.c_[cells.lng, cells.lat])
    return vals[idx]  # (n_cells, 12)


def monthly_frame(cells, rain, rows_cell_idx, months):
    """Matriks fitur bahaya untuk pasangan (indeks sel, bulan 1-12)."""
    rows_cell_idx = np.asarray(rows_cell_idx)
    months = np.asarray(months)
    c = cells.iloc[rows_cell_idx]
    r = rain[rows_cell_idx, months - 1]
    return pd.DataFrame({
        "elevasi": c.elevasi.values, "kemiringan": c.kemiringan.values,
        "jarak_kawasan_km": c.jarak_kawasan_km.values, "dalam_kawasan": c.dalam_kawasan.values,
        "curah_hujan_mm": r, "anomali_hujan_mm": r - rain[rows_cell_idx].mean(axis=1),
        "bulan_sin": np.sin(2 * np.pi * months / 12), "bulan_cos": np.cos(2 * np.pi * months / 12),
    })


# ---------------------------------------------------------------- data kehadiran
def load_presences(cells, sumatra):
    g = pd.DataFrame(json.loads((RAW / "gbif.json").read_text()))
    g["sumber"] = "GBIF"
    op = BASE / "data" / "incidents_operator.csv"
    if op.exists():
        o = pd.read_csv(op)
        if len(o):
            o["sumber"] = "Operator"
            o["year"] = pd.to_datetime(o.tanggal).dt.year
            o["month"] = pd.to_datetime(o.tanggal).dt.month
            g = pd.concat([g, o[["species", "lat", "lng", "year", "month", "sumber"]]], ignore_index=True)
    total = len(g)
    g = g[g.month.notna() & (g.year.fillna(0) >= 1990)]
    # koordinat satwa terancam di GBIF/iNaturalist disamarkan ~31 km -> terima s.d. 35 km
    g = g[g.uncertainty_m.isna() | (g.uncertainty_m <= 35000)]
    g = g[contains_xy(sumatra, g.lng.values, g.lat.values)].copy()
    g["month"] = g.month.astype(int)
    g["uncertainty_m"] = g.uncertainty_m.fillna(0)
    _, g["cell_idx"] = cKDTree(np.c_[cells.lng, cells.lat]).query(np.c_[g.lng, g.lat])
    # thinning: satu titik per spesies x sel x bulan (kurangi bias pengambilan sampel)
    thin = g.drop_duplicates(["species", "cell_idx", "month"]).reset_index(drop=True)
    log(f"kehadiran: {total} mentah -> {len(g)} lolos filter -> {len(thin)} setelah thinning")
    return g, thin


def expand_uncertain(pres, cells):
    """Titik dengan ketidakpastian > ukuran sel disebar ke semua sel dalam radiusnya, bobot 1/k."""
    tree = cKDTree(km_xy(cells.lng, cells.lat))
    p_xy = km_xy(cells.lng.values[pres.cell_idx], cells.lat.values[pres.cell_idx])
    rows = []
    for i, (xy, unc) in enumerate(zip(p_xy, pres.uncertainty_m.values / 1000)):
        nb = tree.query_ball_point(xy, r=unc) if unc > GRID * 111 / 2 else []
        nb = nb or [int(pres.cell_idx.iloc[i])]
        rows += [(i, c, 1 / len(nb)) for c in nb]
    e = pd.DataFrame(rows, columns=["pres_i", "cell_idx", "w"])
    e["month"] = pres.month.values[e.pres_i]
    return e


# ---------------------------------------------------------------- pemodelan
def make_models(pos, neg):
    rf = RandomForestClassifier(n_estimators=400, min_samples_leaf=3, max_features="sqrt",
                                class_weight="balanced_subsample", n_jobs=-1, random_state=42)
    xgb = XGBClassifier(n_estimators=400, max_depth=4, learning_rate=0.05, subsample=0.8,
                        colsample_bytree=0.8, scale_pos_weight=neg / max(pos, 1),
                        eval_metric="logloss", n_jobs=4, random_state=42)
    return {"Random Forest": rf, "XGBoost": xgb}


def metrics(y, p, w):
    # ambang maxSSS (maksimum sensitivitas + spesifisitas), standar pada model distribusi spesies
    fpr, tpr, thr = roc_curve(y, p, sample_weight=w)
    t = float(thr[np.argmax(tpr - fpr)])
    yhat = (p >= t).astype(int)
    return {
        "auc_roc": round(roc_auc_score(y, p, sample_weight=w), 4),
        "auc_pr": round(average_precision_score(y, p, sample_weight=w), 4),
        "akurasi": round(accuracy_score(y, yhat, sample_weight=w), 4),
        "balanced_accuracy": round(balanced_accuracy_score(y, yhat, sample_weight=w), 4),
        "presisi": round(precision_score(y, yhat, sample_weight=w, zero_division=0), 4),
        "recall": round(recall_score(y, yhat, sample_weight=w, zero_division=0), 4),
        "f1": round(f1_score(y, yhat, sample_weight=w, zero_division=0), 4),
        "ambang": round(min(t, 1.0), 4),
    }


def train_species(sp, pres, cells, rain):
    n_pos = len(pres)
    n_bg = max(10 * n_pos, 3000)
    ex = expand_uncertain(pres, cells)
    bg_cell = RNG.integers(0, len(cells), n_bg)
    bg_month = RNG.integers(1, 13, n_bg)
    X = pd.concat([monthly_frame(cells, rain, ex.cell_idx.values, ex.month.values),
                   monthly_frame(cells, rain, bg_cell, bg_month)], ignore_index=True)
    y = np.r_[np.ones(len(ex)), np.zeros(n_bg)].astype(int)
    w = np.r_[ex.w.values, np.ones(n_bg)]
    # blok spasial 1 derajat; titik yang disebar tetap satu blok dengan titik asalnya
    src = pres.cell_idx.values[ex.pres_i]
    lng = np.r_[cells.lng.values[src], cells.lng.values[bg_cell]]
    lat = np.r_[cells.lat.values[src], cells.lat.values[bg_cell]]
    groups = np.floor(lng).astype(int) * 100 + np.floor(lat).astype(int)

    oof = {name: np.zeros(len(y)) for name in ("Random Forest", "XGBoost")}
    for tr, te in GroupKFold(n_splits=5).split(X, y, groups):
        for name, m in make_models(w[tr][y[tr] == 1].sum(), (y[tr] == 0).sum()).items():
            m.fit(X.iloc[tr], y[tr], sample_weight=w[tr])
            oof[name][te] = m.predict_proba(X.iloc[te])[:, 1]
    oof["Ensemble (RF + XGBoost)"] = (oof["Random Forest"] + oof["XGBoost"]) / 2
    result = {name: metrics(y, p, w) for name, p in oof.items()}

    # kurva ROC (out-of-fold, ensemble) diringkas ~40 titik + confusion matrix pada ambang maxSSS
    fpr, tpr, _ = roc_curve(y, oof["Ensemble (RF + XGBoost)"], sample_weight=w)
    keep = np.unique(np.r_[0, np.linspace(0, len(fpr) - 1, 40).astype(int), len(fpr) - 1])
    roc = [[round(float(fpr[i]), 4), round(float(tpr[i]), 4)] for i in keep]
    t = result["Ensemble (RF + XGBoost)"]["ambang"]
    yhat = (oof["Ensemble (RF + XGBoost)"] >= t).astype(int)
    cm = {k: round(float(w[m].sum()), 1) for k, m in {
        "tp": (y == 1) & (yhat == 1), "fn": (y == 1) & (yhat == 0),
        "fp": (y == 0) & (yhat == 1), "tn": (y == 0) & (yhat == 0)}.items()}

    final = make_models(n_pos, n_bg)
    for m in final.values():
        m.fit(X, y, sample_weight=w)
    log(f"  {sp}: n={n_pos} AUC RF={result['Random Forest']['auc_roc']} "
        f"XGB={result['XGBoost']['auc_roc']} Ens={result['Ensemble (RF + XGBoost)']['auc_roc']}")
    return final, {"n_kehadiran": int(n_pos), "n_background": int(n_bg), "metrik": result, "roc": roc, "confusion": cm}


def predict_all(models, cells, rain):
    n = len(cells)
    idx = np.tile(np.arange(n), 12)
    months = np.repeat(np.arange(1, 13), n)
    X = monthly_frame(cells, rain, idx, months)
    p = np.mean([m.predict_proba(X)[:, 1] for m in models.values()], axis=0)
    return idx, months, p


def exposure(cells):
    dens = np.log1p(cells.kepadatan_permukiman.values)
    dens = dens / dens.max()
    prox = np.exp(-cells.jarak_permukiman_km.values / 5.0)
    return 0.5 * dens + 0.5 * prox


def zone(score):
    return np.select([score >= 75, score >= 50, score >= 25], ["Sangat Tinggi", "Tinggi", "Sedang"], "Rendah")


# ---------------------------------------------------------------- insiden turunan GBIF
def gbif_incidents(g, cells, settlements, scores):
    """Titik GBIF <= 5 km dari permukiman dicatat sebagai interaksi (proksi konflik)."""
    g = g[g.sumber == "GBIF"].copy()
    s_tree = cKDTree(km_xy(settlements.lng, settlements.lat))
    d, idx = s_tree.query(km_xy(g.lng, g.lat))
    g["jarak_permukiman_km"] = d.round(2)
    g["permukiman"] = settlements.nama.values[idx]
    g = g[g.jarak_permukiman_km <= 5].copy()
    c = cells.iloc[g.cell_idx.values]
    g["provinsi"] = c.provinsi.values
    g["kabupaten"] = c.kabupaten.values
    g["jenis_konflik"] = np.select(
        [g.jarak_permukiman_km <= 1.5, c.dalam_kawasan.values == 1], ["Permukiman", "Hutan"], "Perkebunan")
    key = scores.set_index(["cell_id", "species", "month"]).risk_score
    g["skor_risiko"] = [key.get((cid, sp, m), 0) for cid, sp, m in zip(c.cell_id, g.species, g.month)]
    g["tingkat_risiko"] = zone(g.skor_risiko.values)
    g["tanggal"] = [f"{int(y)}-{int(m):02d}-{int(dd) if dd == dd and dd else 1:02d}"
                    for y, m, dd in zip(g.year, g.month, g.day)]
    g["lokasi"] = g.permukiman.where(g.permukiman != "", g.kabupaten) + ", " + g.kabupaten
    g = g.drop_duplicates("gbif_id")
    return g[["gbif_id", "tanggal", "species", "lokasi", "provinsi", "kabupaten", "lat", "lng",
              "jenis_konflik", "tingkat_risiko", "skor_risiko", "jarak_permukiman_km", "dataset"]]


def surrogate_importance(cells, rain, scores_semua):
    """Faktor risiko dominan: permutation importance dari surrogate RF yang meniru skor risiko akhir."""
    s = scores_semua.sample(min(40000, len(scores_semua)), random_state=42)
    ci = s.cell_idx.values
    X = monthly_frame(cells, rain, ci, s.month.values)
    X["jarak_permukiman_km"] = cells.jarak_permukiman_km.values[ci]
    X["kepadatan_permukiman"] = cells.kepadatan_permukiman.values[ci]
    m = RandomForestRegressor(n_estimators=150, min_samples_leaf=5, n_jobs=-1, random_state=42)
    m.fit(X, s.risk_score.values)
    pi = permutation_importance(m, X.iloc[:8000], s.risk_score.values[:8000], n_repeats=5, random_state=42, n_jobs=-1)
    imp = {}
    for f, v in zip(X.columns, pi.importances_mean):
        imp[FEATURE_LABELS[f]] = imp.get(FEATURE_LABELS[f], 0) + max(v, 0)
    tot = sum(imp.values())
    imp = {k: round(100 * v / tot, 1) for k, v in sorted(imp.items(), key=lambda kv: -kv[1])}
    return imp, round(m.score(X, s.risk_score.values), 4)


def main():
    t0 = time.time()
    provs, sumatra, kabs = load_regions()
    log(f"wilayah: {len(provs)} provinsi, {len(kabs)} kabupaten/kota")
    cells = build_grid(sumatra, kabs)
    log(f"grid {GRID} derajat: {len(cells)} sel")
    cells = add_elevation(cells)
    settlements = load_settlements(sumatra)
    protected = load_protected(sumatra)
    log(f"permukiman OSM: {len(settlements)}, kawasan konservasi: {len(protected)}")
    cells = add_covariates(cells, settlements, protected)
    rain = load_rain(cells)
    raw_pres, pres = load_presences(cells, sumatra)

    expo = exposure(cells)
    run = {"dibuat": datetime.now(timezone.utc).isoformat(), "grid_derajat": GRID, "jumlah_sel": len(cells),
           "validasi": "Spatial block CV (blok 1 derajat, GroupKFold k=5)", "fitur_bahaya": HAZARD_FEATURES,
           "formula_risiko": "100 * sqrt(bahaya x keterpaparan)",
           "sumber_data": ["GBIF (kehadiran satwa)", "OpenStreetMap (permukiman, kawasan konservasi)",
                           "geoBoundaries (batas administrasi)", "Open-Meteo / Copernicus DEM (elevasi)",
                           "NASA POWER (klimatologi curah hujan)"],
           "jumlah_insiden_operator": int((raw_pres.sumber == "Operator").sum()), "spesies": {}}
    frames = []
    for sp in SPECIES:
        sp_pres = pres[pres.species == sp]
        if len(sp_pres) < 20:
            log(f"  {sp}: dilewati (n={len(sp_pres)} < 20)")
            continue
        models, info = train_species(sp, sp_pres, cells, rain)
        run["spesies"][sp] = info
        idx, months, hz = predict_all(models, cells, rain)
        hz = hz / hz.max()
        score = np.round(100 * np.sqrt(hz * expo[idx]), 1)
        frames.append(pd.DataFrame({"cell_idx": idx, "cell_id": cells.cell_id.values[idx], "species": sp,
                                    "month": months, "hazard": hz.round(4), "exposure": expo[idx].round(4),
                                    "risk_score": score}))
    scores = pd.concat(frames, ignore_index=True)
    semua = scores.loc[scores.groupby(["cell_idx", "month"]).risk_score.idxmax()].copy()
    semua["species"] = "semua"
    scores = pd.concat([scores, semua], ignore_index=True)
    scores["zone"] = zone(scores.risk_score.values)

    imp, r2 = surrogate_importance(cells, rain, semua)
    run["faktor_risiko"] = imp
    run["surrogate_r2"] = r2
    ens = [v["metrik"]["Ensemble (RF + XGBoost)"] for v in run["spesies"].values()]
    w = [v["n_kehadiran"] for v in run["spesies"].values()]
    run["ringkasan"] = {k: round(float(np.average([e[k] for e in ens], weights=w)), 4) for k in ens[0]}

    incidents = gbif_incidents(raw_pres, cells, settlements, scores)
    log(f"insiden turunan GBIF (<=5 km permukiman): {len(incidents)}")

    cells.drop(columns=[]).to_csv(OUT / "cells.csv", index=False)
    scores.drop(columns=["cell_idx"]).to_csv(OUT / "risk_scores.csv", index=False)
    incidents.to_csv(OUT / "incidents_gbif.csv", index=False)
    run["durasi_detik"] = round(time.time() - t0, 1)
    (OUT / "model_run.json").write_text(json.dumps(run, indent=2, ensure_ascii=False))

    feats = [{"type": "Feature", "properties": {"nama": k["nama"], "provinsi": k["provinsi"]},
              "geometry": mapping(k["geom"].simplify(0.01, preserve_topology=True))} for k in kabs]
    (OUT / "kabupaten.geojson").write_text(json.dumps({"type": "FeatureCollection", "features": feats}))

    # pemeriksaan kewarasan hasil
    assert scores.risk_score.between(0, 100).all()
    assert set(scores.zone) <= {"Rendah", "Sedang", "Tinggi", "Sangat Tinggi"}
    assert run["ringkasan"]["auc_roc"] > 0.5, "model tidak lebih baik dari acak"
    log(f"selesai dalam {run['durasi_detik']} detik. Ringkasan: {run['ringkasan']}")


if __name__ == "__main__":
    main()
