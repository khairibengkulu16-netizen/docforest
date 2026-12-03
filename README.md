# SPATIO · DocForest

**Spatio-Temporal Machine Learning for Human-Wildlife Conflict Risk Mapping in Tropical Forest Landscapes**

Sistem pemetaan risiko konflik manusia–satwa liar (gajah, harimau, beruang madu, tapir, orangutan) di Pulau Sumatra, berbasis data spasial-temporal dan machine learning. Aplikasi juga mempertahankan modul **manajemen dokumen DocForest** (dokumen umum/rahasia dengan izin akses).

## Fitur

| Menu | Isi |
|---|---|
| Dashboard | Indeks risiko, luas area risiko tinggi, hotspot, AUC model, prediksi bulan depan, heatmap, tren bulanan, peringatan |
| Peta Risiko | Heatmap per satwa & bulan, batas kabupaten, titik konflik, detail lokasi (klik peta/titik) |
| Analitik | Tren insiden, faktor risiko dominan, distribusi jenis konflik, insight spasial-temporal |
| Prediksi ML | Peringkat kabupaten prioritas, konfigurasi & evaluasi model, latih ulang model (admin) |
| Data | CRUD data konflik (filter, pencarian, input koordinat lewat peta) |
| Laporan | Rekap risiko, hotspot, per wilayah, per satwa, per bulan, peta zonasi, data konflik → **PDF, Excel, GeoJSON, Shapefile** |
| Dokumen / Admin | Modul DocForest: dokumen, izin akses, persetujuan user |

## Menjalankan

Kebutuhan: PHP 8.2+, Composer, MySQL (MAMP), Python 3.9+ (hanya untuk melatih ulang model).

```bash
composer install
cp .env.example .env && php artisan key:generate   # sesuaikan DB_* (MAMP default: port 8889, user root)
php artisan migrate
php artisan db:seed            # akun admin awal (lihat database/seeders/DatabaseSeeder.php)
php artisan spatio:import      # impor hasil model yang sudah ada di ml/output
php artisan serve              # buka http://127.0.0.1:8000
```

Jika diakses lewat MAMP (`http://localhost/docforest`), `.htaccess` di root meneruskan semua permintaan ke `public/`.

## Pipeline Machine Learning (`ml/`)

```bash
python3 -m venv ml/.venv && ml/.venv/bin/pip install -r ml/requirements.txt
ml/.venv/bin/python ml/fetch_data.py   # unduh data mentah (sekali saja, ±3 menit) -> ml/data/raw
php artisan spatio:train               # latih model (±1 menit) + impor ke database
```

Tombol **Jalankan Prediksi Baru** (menu Prediksi ML, khusus admin) menjalankan `spatio:train` yang sama. Insiden yang diinput operator ikut menjadi data latih.

### Metodologi

Kerangka risiko **Risiko = f(Bahaya, Keterpaparan)**:

1. **Unit analisis**: grid 0,1° (±11 km), 3.669 sel daratan Sumatra (8 provinsi) × 12 bulan.
2. **Bahaya (hazard)**: peluang kehadiran satwa, model *presence–background* per spesies.
   - Data kehadiran: GBIF (1990–sekarang), *thinning* satu titik per spesies × sel × bulan.
   - Koordinat satwa terancam di GBIF/iNaturalist disamarkan ±31 km; titik dengan ketidakpastian > ukuran sel disebar ke semua sel dalam radiusnya dengan bobot 1/k.
   - Fitur: elevasi, kemiringan, jarak & status kawasan konservasi, curah hujan bulanan, anomali curah hujan, musim (sin/cos bulan).
   - Model: **Random Forest** dan **XGBoost**, hasil akhir rata-rata keduanya (ensemble).
3. **Keterpaparan (exposure)**: kepadatan permukiman (radius 10 km, bobot kota/kecamatan/desa) dan kedekatan permukiman (OSM).
4. **Skor risiko** = 100 × √(bahaya × keterpaparan); zona Rendah 0–24, Sedang 25–49, Tinggi 50–74, Sangat Tinggi 75–100.
5. **Validasi**: *spatial block cross-validation* (blok 1°, GroupKFold k=5) agar autokorelasi spasial tidak membuat metrik terlalu optimistis. Metrik: AUC-ROC, AUC-PR, balanced accuracy, presisi, recall, F1 pada ambang maxSSS.
6. **Faktor risiko dominan**: *permutation importance* dari model surrogate yang meniru skor risiko akhir.

Hasil saat ini (lihat `ml/output/model_run.json`): AUC ensemble per spesies 0,69–0,89, rata-rata tertimbang 0,80.

### Sumber data

| Data | Sumber | Lisensi |
|---|---|---|
| Kehadiran satwa | [GBIF](https://www.gbif.org) | CC0 / CC-BY (per dataset) |
| Permukiman, kawasan konservasi | [OpenStreetMap](https://www.openstreetmap.org) via Overpass API | ODbL |
| Batas provinsi/kabupaten | [geoBoundaries](https://www.geoboundaries.org) | CC-BY 4.0 |
| Elevasi | [Open-Meteo](https://open-meteo.com) (Copernicus DEM 90 m) | CC-BY 4.0 |
| Curah hujan (klimatologi bulanan) | [NASA POWER](https://power.larc.nasa.gov) | Publik |
| Foto latar (Panorama Bukit Tapan, TN Kerinci Seblat) | [Rico Yuliyanto, Wikimedia Commons](https://commons.wikimedia.org/wiki/File:Panorama_Bukit_Tapan_Taman_Nasional_Kerinci_Seblat.jpg) | CC BY-SA 4.0 |
| Foto Gajah Sumatera | [Léodras, Wikimedia Commons](https://commons.wikimedia.org/wiki/File:Elephant_Sumatra_ProfilG.jpg) | CC BY-SA 4.0 |
| Foto Harimau Sumatera | [NasserHalaweh, Wikimedia Commons](https://commons.wikimedia.org/wiki/File:Felidae_Panthera_tigris_sumatrae_3.jpg) | CC BY-SA 4.0 |
| Foto Beruang Madu | [Rushen, Wikimedia Commons](https://commons.wikimedia.org/wiki/File:Helarctos_malayanus,_Sun_bear_-_Kaeng_Krachan_National_Park_(50770053781).jpg) | CC BY-SA 2.0 |
| Foto Tapir Asia | [Jan Ebr, Wikimedia Commons](https://commons.wikimedia.org/wiki/File:Tapirus_indicus_114713925.jpg) | CC BY 4.0 |
| Foto Orangutan Sumatera | [H. Zell, Wikimedia Commons](https://commons.wikimedia.org/wiki/File:Pongo_abelii_-_Tierpark_Hagenbeck_01.jpg) | CC BY-SA 3.0 |

### Keterbatasan (perlu dicantumkan di laporan)

- **Tidak ada dataset kejadian konflik Sumatra yang terbuka.** Data Konflik bersumber GBIF adalah **proksi interaksi**: kemunculan satwa ≤ 5 km dari permukiman. Jenis konflik (Permukiman ≤ 1,5 km; Hutan di dalam kawasan konservasi; selain itu Perkebunan) diturunkan dengan aturan tersebut. Setiap baris memiliki ID GBIF yang bisa ditelusuri.
- Data kejadian resmi (BKSDA/KLHK) dapat diinput lewat menu Data, lalu model dilatih ulang.
- Data GBIF bias ke lokasi yang mudah diakses pengamat; orangutan mendominasi jumlah titik.
- Curah hujan memakai klimatologi (rata-rata jangka panjang), sehingga prediksi bersifat pola musiman, bukan prakiraan harian.

## Pengujian

```bash
php artisan test                                          # aplikasi Laravel (89 test: kasus positif & negatif)
ml/.venv/bin/python -m unittest ml/test_pipeline.py -v    # pipeline ML (17 test)
```

| File | Cakupan |
|---|---|
| `tests/Feature/AuthTest.php` | login, register, akun belum disetujui, throttle login, akses tamu |
| `tests/Feature/IncidentTest.php` | CRUD data konflik, validasi input, koordinat di luar Sumatra, hak akses, XSS |
| `tests/Feature/SearchAndRiskPagesTest.php` | pencarian global, parameter filter tidak valid, latih ulang model |
| `tests/Feature/ReportExportTest.php` | ekspor PDF/Excel/GeoJSON/Shapefile, filter, format tidak valid |
| `tests/Feature/DocumentAccessTest.php` | upload dokumen, dokumen rahasia, alur izin satu kali unduh |
| `tests/Feature/AdminAndAccountTest.php` | aksi admin, notifikasi, profil, mass assignment |
| `tests/Unit/RiskLogicTest.php` | batas zona risiko, writer Shapefile |
| `ml/test_pipeline.py` | zona, metrik evaluasi, penyebaran titik tersamar, fitur, konsistensi keluaran model |
