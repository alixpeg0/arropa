<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $items = json_decode(file_get_contents(database_path('seeders/trip-examples.json')), true, 512, JSON_THROW_ON_ERROR);
        Schema::create('trip_examples', function (Blueprint $table) {
            $table->string('slug', 60)->primary();
            $table->uuid('original')->unique();
            $table->json('example');
        });
        foreach ($items as $item) {
            $original = $item['original'];
            unset($item['original']);
            DB::table('trip_examples')->insert([
                'slug' => $item['slug'], 'original' => $original,
                'example' => json_encode($item, JSON_THROW_ON_ERROR),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('trip_examples');
    }
};