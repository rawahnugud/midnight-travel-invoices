<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoice_restorations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->restrictOnDelete();
            $table->foreignId('removed_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('removed_at');
            $table->foreignId('restored_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('restored_at');
        });
    }

    public function down(): void
    {
        if (DB::table('invoice_restorations')->exists()) {
            throw new RuntimeException('Cannot remove invoice restoration history.');
        }
        Schema::dropIfExists('invoice_restorations');
    }
};
