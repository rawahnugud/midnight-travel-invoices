<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoice_checks', function (Blueprint $table) {
            $table->id();
            // A signed link can outlive a permanently deleted invoice.
            $table->unsignedBigInteger('invoice_id');
            $table->dateTime('checked_at')->index();
            $table->string('result', 20);
            $table->string('kind', 16);
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('client', 80);
            $table->string('language', 16)->nullable();
            $table->string('network', 48)->nullable();
            $table->index(['invoice_id', 'kind', 'checked_at']);
        });
    }

    public function down(): void
    {
        if (\Illuminate\Support\Facades\DB::table('invoice_checks')->exists()) {
            throw new RuntimeException('Preserve the verification history before rolling back.');
        }
        Schema::dropIfExists('invoice_checks');
    }
};
