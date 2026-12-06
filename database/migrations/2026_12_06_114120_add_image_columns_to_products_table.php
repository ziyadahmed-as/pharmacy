<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            if (! Schema::hasColumn('products', 'image_path')) {
                $table->string('image_path')->nullable();
            }
            if (! Schema::hasColumn('products', 'thumbnail_path')) {
                $table->string('thumbnail_path')->nullable();
            }
        });
    }

    public function down(): void
    {
        $cols = array_values(array_filter(
            ['image_path', 'thumbnail_path'],
            fn (string $c): bool => Schema::hasColumn('products', $c)
        ));

        if ($cols !== []) {
            Schema::table('products', function (Blueprint $table) use ($cols): void {
                $table->dropColumn($cols);
            });
        }
    }
};
