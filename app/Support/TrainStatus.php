<?php

namespace App\Support;

use Illuminate\Support\Facades\File;

/** Status pelatihan model (dipakai command spatio:train & halaman Prediksi ML). */
class TrainStatus
{
    public static function file(): string
    {
        return config('app.spatio_train_status') ?? storage_path('app/spatio-train.json');   // bisa diarahkan ke file lain saat test
    }

    public static function get(): array
    {
        return is_file(self::file()) ? (json_decode(File::get(self::file()), true) ?: ['state' => 'idle']) : ['state' => 'idle'];
    }

    /** Gabungkan nilai baru ke status yang ada. */
    public static function set(array $values): array
    {
        $status = $values + (is_file(self::file()) ? self::get() : []);
        File::put(self::file(), json_encode($status));

        return $status;
    }
}
