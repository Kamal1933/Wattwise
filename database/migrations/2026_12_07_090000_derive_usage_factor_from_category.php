<?php

use Illuminate\Database\Migrations\Migration;

/**
 * Sengaja kosong. "Faktor pemakaian" tidak lagi diisi pengguna, tetapi nilai yang
 * sudah tersimpan pada data lama dipertahankan agar estimasi tidak berubah.
 * Peralatan baru mendapat faktor otomatis dari Appliance::defaultUsageFactorFor().
 */
return new class extends Migration
{
    public function up(): void
    {
        //
    }

    public function down(): void
    {
        //
    }
};
