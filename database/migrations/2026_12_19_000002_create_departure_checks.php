<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('departure_checks', function (Blueprint $table) {
            $table->foreignId('itinerary_id')->constrained('saved_itineraries')->cascadeOnDelete();
            $table->unsignedInteger('segment');
            $table->unsignedInteger('passenger');
            $table->foreignId('checked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('checked_at');
            $table->primary(['itinerary_id', 'segment', 'passenger']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('departure_checks');
    }
};
