<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('team_about_settings', function (Blueprint $table): void {
            $table->json('noc_phone_ids')->nullable();
            $table->unsignedBigInteger('noc_general_email_id')->nullable();
            $table->unsignedBigInteger('noc_partnership_email_id')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('team_about_settings', function (Blueprint $table): void {
            $table->dropColumn(['noc_phone_ids', 'noc_general_email_id', 'noc_partnership_email_id']);
        });
    }
};
