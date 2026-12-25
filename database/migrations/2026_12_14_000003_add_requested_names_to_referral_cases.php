<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('referral_cases', function (Blueprint $table): void {
            $table->text('requested_hospital')->nullable();
            $table->text('requested_treatment')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('referral_cases', function (Blueprint $table): void {
            $table->dropColumn(['requested_hospital', 'requested_treatment']);
        });
    }
};
