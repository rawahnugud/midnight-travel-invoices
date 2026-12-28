<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('letter_granted_by')->nullable();
        });
        // Never guess between multiple administrators' signatures.
        $admins = DB::table('users')->whereNull('deleted_at')->where('role', 'admin')->pluck('id');
        if ($admins->count() === 1) {
            DB::table('users')->whereNull('deleted_at')->where('role', 'staff')
                ->whereIn('letter_access', ['general', 'bank', 'both'])
                ->update(['letter_granted_by' => $admins->first()]);
        }
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('letter_granted_by'));
    }
};
