<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;

/**
 * Biznes reytingi: ball yozuvlari, biznes/mahsulot/xom ashyo rasmlari va
 * reytingda nimalar ko'rinishini egasi tanlaydigan sozlamalar.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rating_points', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('shop_id')->constrained()->cascadeOnDelete();
            $table->string('type', 16);
            $table->unsignedSmallInteger('points');
            // Bir xil sabab uchun ball ikki marta berilmasligi uchun kalit
            // (masalan, kunlik chiqimda — sana).
            $table->string('ref', 64);
            $table->timestamp('seen_at')->nullable();
            $table->timestamps();

            $table->unique(['shop_id', 'type', 'ref']);
            $table->index(['shop_id', 'created_at']);
        });

        Schema::table('shops', function (Blueprint $table) {
            $table->string('image_path')->nullable();
            $table->boolean('rating_show_phone')->default(false);
            $table->boolean('rating_show_products')->default(false);
            $table->boolean('rating_show_location')->default(false);
        });

        Schema::table('bread_categories', function (Blueprint $table) {
            $table->string('image_path')->nullable();
        });

        Schema::table('ingredients', function (Blueprint $table) {
            $table->string('image_path')->nullable();
        });

        // Mavjud bizneslar reytingga bo'sh kirmasin: o'tgan chiqim kunlari,
        // sozlash va premium uchun ballar (animatsiyasiz — ko'rilgan deb).
        if (! app()->runningUnitTests()) {
            Artisan::call('rating:backfill');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('rating_points');

        Schema::table('shops', function (Blueprint $table) {
            $table->dropColumn(['image_path', 'rating_show_phone', 'rating_show_products', 'rating_show_location']);
        });

        Schema::table('bread_categories', function (Blueprint $table) {
            $table->dropColumn('image_path');
        });

        Schema::table('ingredients', function (Blueprint $table) {
            $table->dropColumn('image_path');
        });
    }
};
