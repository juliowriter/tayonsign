<?php

use App\Support\Promo;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('promo_slots', function (Blueprint $table) {
            $table->id();
            $table->string('key', 32)->unique();
            $table->string('mode', 8)->default('html'); // off | html | image
            $table->json('html')->nullable();   // locale => html
            $table->json('images')->nullable(); // breakpoint => {file, w, h}
            $table->string('link_url', 500)->nullable();
            $table->json('alt')->nullable();    // locale => alt text
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        foreach (array_keys(Promo::SLOTS) as $key) {
            DB::table('promo_slots')->insert([
                'key' => $key, 'mode' => 'html',
                'html' => json_encode(Promo::defaultHtml($key), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'images' => '{}', 'link_url' => Promo::link($key, 'en'), 'alt' => '{}',
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('promo_slots');
    }
};
