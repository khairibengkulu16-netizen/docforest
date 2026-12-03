<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conflict_incidents', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal')->index();
            $table->string('species', 20)->index();
            $table->string('lokasi');
            $table->string('provinsi', 60)->index();
            $table->string('kabupaten', 100);
            $table->decimal('lat', 9, 6);
            $table->decimal('lng', 9, 6);
            $table->string('jenis_konflik', 30);
            $table->string('tingkat_risiko', 20);
            $table->float('skor_risiko')->nullable();
            $table->string('sumber', 20)->default('Operator');
            $table->string('referensi')->nullable()->unique();
            $table->text('keterangan')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('risk_cells', function (Blueprint $table) {
            $table->string('cell_id', 20)->primary();
            $table->decimal('lat', 7, 3);
            $table->decimal('lng', 7, 3);
            $table->string('provinsi', 60)->index();
            $table->string('kabupaten', 100);
            $table->float('luas_km2');
            $table->float('elevasi');
            $table->float('kemiringan');
            $table->float('jarak_permukiman_km');
            $table->string('permukiman_terdekat')->nullable();
            $table->float('kepadatan_permukiman');
            $table->float('jarak_kawasan_km');
            $table->boolean('dalam_kawasan');
            $table->string('kawasan_terdekat')->nullable();
        });

        Schema::create('risk_scores', function (Blueprint $table) {
            $table->id();
            $table->string('cell_id', 20)->index();
            $table->string('species', 20);
            $table->unsignedTinyInteger('month');
            $table->float('hazard');
            $table->float('exposure');
            $table->float('risk_score');
            $table->string('zone', 20);
            $table->index(['species', 'month']);
        });

        Schema::create('model_runs', function (Blueprint $table) {
            $table->id();
            $table->json('data');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('model_runs');
        Schema::dropIfExists('risk_scores');
        Schema::dropIfExists('risk_cells');
        Schema::dropIfExists('conflict_incidents');
    }
};
