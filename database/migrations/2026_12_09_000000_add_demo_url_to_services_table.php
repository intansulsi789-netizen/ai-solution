<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tautan opsional ke demo / produk live dari sebuah layanan.
     */
    public function up(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->string('demo_url')->nullable()->after('image');
            $table->text('demo_deskripsi')->nullable()->after('demo_url');
        });
    }

    public function down(): void
    {
        $columns = array_values(array_filter(
            ['demo_url', 'demo_deskripsi'],
            fn ($column) => Schema::hasColumn('services', $column)
        ));

        if ($columns) {
            Schema::table('services', function (Blueprint $table) use ($columns) {
                $table->dropColumn($columns);
            });
        }
    }
};
