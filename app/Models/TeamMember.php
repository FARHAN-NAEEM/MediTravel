<?php

namespace App\Models;

use App\Models\Concerns\AuditsTeamChanges;
use App\Models\Concerns\HasLocalizedContent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TeamMember extends Model
{
    use AuditsTeamChanges, HasLocalizedContent, SoftDeletes;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'is_published' => 'boolean', 'joined_at' => 'date'];
    }

    public function getEmployeeNumberAttribute(): string
    {
        return 'AHC-'.str_pad((string) $this->id, 6, '0', STR_PAD_LEFT);
    }

    public function designation()
    {
        return $this->belongsTo(TeamDesignation::class, 'team_designation_id');
    }

    public function additionalDesignations()
    {
        return $this->belongsToMany(TeamDesignation::class, 'team_member_designation');
    }

    public function documents()
    {
        return $this->hasMany(TeamDocument::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_active', true)->where('is_published', true)
            ->whereHas('designation', fn ($q) => $q->where('is_active', true));
    }

    public function photoUrl(): string
    {
        return route('team.photo', $this);
    }

    public function titles(): string
    {
        return collect([$this->localized('founder_title'), $this->designation?->localized('name')])
            ->merge($this->additionalDesignations->where('is_active', true)->map(fn ($d) => $d->localized('name')))
            ->filter()->unique()->implode(' · ');
    }
}
