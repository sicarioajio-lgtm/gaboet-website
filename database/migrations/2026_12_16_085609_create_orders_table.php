<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('code', 24)->unique();            // KND-20261216-AB12CD
            $table->string('token', 64);                     // rahasia untuk link status customer
            $table->string('status', 20)->default('pending')->index(); // status DP
            $table->string('stage', 20)->default('menunggu_dp')->index(); // tahapan proyek
            $table->string('env', 10)->default('demo');      // demo | test | live
            $table->string('lang', 2)->default('id');

            $table->string('customer_name', 100);
            $table->string('customer_email', 150);
            $table->string('customer_phone', 20);
            $table->string('customer_company', 120)->nullable();
            $table->string('customer_country', 5)->default('ID'); // ID | OTHER
            $table->text('customer_notes')->nullable();

            $table->foreignId('package_id')->nullable()->constrained()->nullOnDelete();
            $table->string('package_name', 80);              // disalin agar riwayat tetap utuh
            $table->unsignedBigInteger('package_price');
            $table->unsignedTinyInteger('dp_percent');
            $table->unsignedBigInteger('dp_amount');
            $table->decimal('ppn_percent', 5, 2);
            $table->unsignedBigInteger('dp_ppn');
            $table->unsignedBigInteger('dp_total');
            $table->unsignedBigInteger('final_price');       // harga final setelah ruang lingkup disepakati

            $table->timestamp('paid_at')->nullable();         // waktu DP lunas
            $table->timestamp('last_synced_at')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
