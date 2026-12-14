<?php

namespace App\Models;

use App\Models\Concerns\AuditsTeamChanges;
use App\Models\Concerns\HasLocalizedContent;
use Illuminate\Database\Eloquent\Model;

class TeamAboutSetting extends Model
{
    use AuditsTeamChanges, HasLocalizedContent;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['noc_phone_ids' => 'array'];
    }
}
