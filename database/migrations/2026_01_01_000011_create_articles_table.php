<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('articles')) {
            return;
        }

        Schema::create('articles', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('tieu_de');
            $table->string('chuyen_muc')->default('Tin tức');
            $table->date('ngay')->nullable();
            $table->longText('anh')->nullable();
            $table->text('tom_tat')->nullable();
            $table->json('tags')->nullable();
            $table->boolean('mac_dinh')->default(false);
            $table->longText('noi_dung')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('articles');
    }
};
