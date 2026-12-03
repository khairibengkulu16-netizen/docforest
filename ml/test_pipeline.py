"""Test fungsi inti pipeline ML (kasus positif & negatif).

Jalankan: ml/.venv/bin/python -m unittest ml/test_pipeline.py -v
"""
import sys
import unittest
from pathlib import Path

import numpy as np
import pandas as pd

sys.path.insert(0, str(Path(__file__).parent))
import train  # noqa: E402


def fake_cells(n_side=10, step=train.GRID):
    """Grid sintetis kecil n x n sel di sekitar ekuator (hanya untuk test)."""
    xs, ys = np.meshgrid(100 + np.arange(n_side) * step, -1 + np.arange(n_side) * step)
    return pd.DataFrame({
        "lng": xs.ravel().round(3), "lat": ys.ravel().round(3),
        "elevasi": np.linspace(0, 2000, n_side * n_side), "kemiringan": 1.0,
        "jarak_kawasan_km": np.linspace(0, 50, n_side * n_side), "dalam_kawasan": 0,
        "jarak_permukiman_km": np.linspace(0.1, 40, n_side * n_side),
        "kepadatan_permukiman": np.linspace(0, 50, n_side * n_side),
    })


class ZoneTest(unittest.TestCase):
    def test_boundaries(self):
        got = train.zone(np.array([0, 24.9, 25, 49.9, 50, 74.9, 75, 100]))
        self.assertEqual(list(got), ["Rendah", "Rendah", "Sedang", "Sedang", "Tinggi", "Tinggi", "Sangat Tinggi", "Sangat Tinggi"])

    def test_out_of_range_values(self):
        self.assertEqual(list(train.zone(np.array([-10, 250]))), ["Rendah", "Sangat Tinggi"])


class MetricsTest(unittest.TestCase):
    def test_perfect_classifier(self):
        y = np.array([0, 0, 0, 1, 1])
        m = train.metrics(y, np.array([.1, .2, .3, .8, .9]), np.ones(5))
        self.assertEqual(m["auc_roc"], 1.0)
        self.assertEqual(m["recall"], 1.0)
        self.assertEqual(m["balanced_accuracy"], 1.0)

    def test_random_scores_are_near_chance(self):
        rng = np.random.default_rng(0)
        y = rng.integers(0, 2, 4000)
        m = train.metrics(y, rng.random(4000), np.ones(4000))
        self.assertAlmostEqual(m["auc_roc"], .5, delta=.05)

    def test_inverted_classifier_scores_below_chance(self):
        y = np.array([0, 0, 1, 1])
        self.assertEqual(train.metrics(y, np.array([.9, .8, .2, .1]), np.ones(4))["auc_roc"], 0.0)

    def test_sample_weights_change_result(self):
        y = np.array([0, 1, 1])
        p = np.array([.6, .9, .5])
        self.assertNotEqual(train.metrics(y, p, np.array([1, 1, 1]))["auc_roc"],
                            train.metrics(y, p, np.array([1, 1, 50]))["auc_roc"])


class ExpandUncertainTest(unittest.TestCase):
    def setUp(self):
        self.cells = fake_cells()

    def test_precise_point_stays_in_one_cell_with_weight_one(self):
        pres = pd.DataFrame({"cell_idx": [55], "month": [3], "uncertainty_m": [100.0]})
        e = train.expand_uncertain(pres, self.cells)
        self.assertEqual(len(e), 1)
        self.assertEqual(e.cell_idx.iloc[0], 55)
        self.assertEqual(e.w.iloc[0], 1.0)
        self.assertEqual(e.month.iloc[0], 3)

    def test_obscured_point_is_spread_and_weights_sum_to_one(self):
        pres = pd.DataFrame({"cell_idx": [55, 12], "month": [1, 7], "uncertainty_m": [31000.0, 0.0]})
        e = train.expand_uncertain(pres, self.cells)
        spread = e[e.pres_i == 0]
        self.assertGreater(len(spread), 1, "titik disamarkan ~31 km harus disebar ke banyak sel")
        self.assertAlmostEqual(spread.w.sum(), 1.0, places=9)
        self.assertTrue((spread.month == 1).all())
        self.assertAlmostEqual(e[e.pres_i == 1].w.sum(), 1.0)

    def test_zero_uncertainty_is_not_spread(self):
        pres = pd.DataFrame({"cell_idx": [0], "month": [5], "uncertainty_m": [0.0]})
        self.assertEqual(len(train.expand_uncertain(pres, self.cells)), 1)


class FeatureTest(unittest.TestCase):
    def setUp(self):
        self.cells = fake_cells()
        self.rain = np.tile(np.arange(1, 13, dtype=float) * 10, (len(self.cells), 1))   # Jan=10 ... Des=120 mm

    def test_monthly_frame_columns_and_values(self):
        X = train.monthly_frame(self.cells, self.rain, [0, 1], [1, 12])
        self.assertEqual(list(X.columns), train.HAZARD_FEATURES)
        self.assertEqual(list(X.curah_hujan_mm), [10.0, 120.0])
        self.assertAlmostEqual(X.anomali_hujan_mm.iloc[0], 10 - 65)   # rata-rata tahunan 65
        # Desember & Januari berdekatan di lingkaran musim
        self.assertLess(abs(X.bulan_cos.iloc[0] - X.bulan_cos.iloc[1]), .2)

    def test_no_human_features_in_hazard_model(self):
        # keterpaparan dihitung terpisah — fitur manusia tidak boleh bocor ke model bahaya
        for f in ("jarak_permukiman_km", "kepadatan_permukiman"):
            self.assertNotIn(f, train.HAZARD_FEATURES)

    def test_exposure_is_bounded_and_monotonic(self):
        e = train.exposure(self.cells)
        self.assertTrue(((e >= 0) & (e <= 1)).all())
        near_dense = e[np.argmax(self.cells.kepadatan_permukiman.values)]
        far_empty = e[np.argmin(self.cells.kepadatan_permukiman.values)]
        self.assertGreater(near_dense, far_empty)

    def test_km_projection_scale(self):
        a, b = train.km_xy([100.0, 101.0], [0.0, 0.0])
        self.assertAlmostEqual(b[0] - a[0], 111.32, places=1)


class OutputTest(unittest.TestCase):
    """Cek hasil keluaran nyata di ml/output (dilewati bila pipeline belum dijalankan)."""

    @classmethod
    def setUpClass(cls):
        out = Path(__file__).parent / "output"
        if not (out / "risk_scores.csv").exists():
            raise unittest.SkipTest("ml/output belum ada — jalankan train.py dulu")
        cls.scores = pd.read_csv(out / "risk_scores.csv")
        cls.cells = pd.read_csv(out / "cells.csv")

    def test_scores_in_range_and_zones_consistent(self):
        s = self.scores
        self.assertTrue(s.risk_score.between(0, 100).all())
        self.assertTrue((train.zone(s.risk_score.values) == s.zone.values).all())

    def test_every_cell_has_12_months_for_every_species(self):
        n = self.scores.groupby(["cell_id", "species"]).month.nunique()
        self.assertTrue((n == 12).all())
        self.assertEqual(set(self.scores.species), {"semua", "gajah", "harimau", "beruang", "tapir", "orangutan"})

    def test_semua_is_max_over_species(self):
        p = self.scores.pivot_table(index=["cell_id", "month"], columns="species", values="risk_score")
        sp = p.drop(columns="semua")
        self.assertTrue(np.allclose(p["semua"], sp.max(axis=1)))

    def test_cells_are_on_sumatra(self):
        c = self.cells
        self.assertTrue(c.lng.between(95, 106.2).all() and c.lat.between(-6.2, 6.2).all())
        self.assertEqual(set(c.provinsi), set(train.PROVINCES.values()))


if __name__ == "__main__":
    unittest.main()
