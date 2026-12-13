<?php

namespace App\Models;

use App\Models\Concerns\AuditsTeamChanges;
use App\Models\Concerns\HasLocalizedContent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TeamDesignation extends Model
{
    use AuditsTeamChanges, HasLocalizedContent;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public static function sections(): array
    {
        return ['leadership' => __('team.leadership'), 'executive' => __('team.executive'), 'team' => __('team.team')];
    }

    protected static function booted(): void
    {
        static::deleting(function (self $record): void {
            if (TeamMember::withTrashed()->where('team_designation_id', $record->id)->exists()
                || DB::table('team_member_designation')->where('team_designation_id', $record->id)->exists()) {
                throw ValidationException::withMessages(['designation' => __('team.designation_in_use')]);
            }
        });
    }
}
