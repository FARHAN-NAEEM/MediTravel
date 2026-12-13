<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class TeamNumberService
{
    public static function employee(int $year): string
    {
        return DB::transaction(function () use ($year) {
            DB::table('team_number_sequences')->insertOrIgnore(['year' => $year, 'last_number' => 0]);
            $sequence = DB::table('team_number_sequences')->where('year', $year)->lockForUpdate()->first();
            $next = $sequence->last_number + 1;
            DB::table('team_number_sequences')->where('year', $year)->update(['last_number' => $next]);

            return 'AHC-'.$year.'-'.str_pad((string) $next, 3, '0', STR_PAD_LEFT);
        }, 5);
    }

    public static function document(string $type): string
    {
        do {
            $letters = '';
            for ($i = 0; $i < 4; $i++) {
                $letters .= 'ABCDEFGHJKLMNPQRSTUVWXYZ'[random_int(0, 23)];
            }
            $number = ($type === 'noc' ? 'NOC' : 'ID').'-'.$letters.'-'.random_int(100000, 999999);
        } while (DB::table('team_documents')->where('document_number', $number)->exists());

        return $number;
    }
}
