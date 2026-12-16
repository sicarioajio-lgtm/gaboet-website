<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('packages', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();          // dipakai di URL: /order?paket=starter
            $table->string('name', 80);
            $table->string('description')->nullable();
            $table->unsignedBigInteger('price');           // Rupiah, belum termasuk PPN
            $table->boolean('is_active')->default(true);   // tampil & bisa dipesan online
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        DB::table('packages')->insert([
            ['code' => 'starter', 'name' => 'Starter', 'description' => 'Website company profile / landing page', 'price' => 9150000, 'is_active' => true, 'sort' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'growth', 'name' => 'Growth', 'description' => 'Web app atau aplikasi mobile kustom', 'price' => 58000000, 'is_active' => true, 'sort' => 2, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('packages');
    }
};
