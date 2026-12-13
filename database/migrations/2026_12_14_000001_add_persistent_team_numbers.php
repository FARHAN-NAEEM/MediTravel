<?php

use App\Services\TeamNumberService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('team_number_sequences', function (Blueprint $table) {
            $table->unsignedSmallInteger('year')->primary();
            $table->unsignedBigInteger('last_number')->default(0);
        });
        Schema::table('team_members', function (Blueprint $table) {
            $table->string('employee_number')->nullable()->unique();
        });
        Schema::table('team_documents', function (Blueprint $table) {
            $table->string('document_number')->nullable()->unique();
        });
        // Include archived members so their identifiers are never reassigned.
        DB::table('team_members')->orderBy('id')->each(function ($member) {
            if ($member->joined_at) {
                DB::table('team_members')->where('id', $member->id)->update([
                    'employee_number' => TeamNumberService::employee((int) substr($member->joined_at, 0, 4)),
                ]);
            }
        });
        DB::table('team_documents')->orderBy('id')->each(function ($document) {
            DB::table('team_documents')->where('id', $document->id)->update([
                'document_number' => $document->status === 'draft'
                    ? TeamNumberService::document($document->type)
                    : 'AHC-'.strtoupper($document->type).'-'.str_pad((string) $document->id, 7, '0', STR_PAD_LEFT),
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('team_documents', function (Blueprint $table) {
            $table->dropUnique(['document_number']);
            $table->dropColumn('document_number');
        });
        Schema::table('team_members', function (Blueprint $table) {
            $table->dropUnique(['employee_number']);
            $table->dropColumn('employee_number');
        });
        Schema::dropIfExists('team_number_sequences');
    }
};
