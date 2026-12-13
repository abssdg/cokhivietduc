<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Bảng products đã tồn tại trong MySQL từ bản PHP cũ (api/db.php)
     * thì giữ nguyên dữ liệu, chỉ tạo khi cài mới hoàn toàn.
     */
    public function up(): void
    {
        if (Schema::hasTable('products')) {
            return;
        }

        Schema::create('products', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('ten');
            $table->string('gia')->default('');
            $table->longText('anh')->nullable();
            $table->json('anh_phu')->nullable();
            $table->string('nhan')->default('');
            $table->string('danh_muc')->default('Sản phẩm khác');
            $table->boolean('noi_bat')->default(false);
            $table->boolean('mac_dinh')->default(false);
            $table->text('mo_ta')->nullable();
            $table->json('thong_so')->nullable();
            $table->longText('noi_dung')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
