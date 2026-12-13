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

    protected $guarded = ['id', 'employee_number'];

    protected static function booted(): void
    {
        static::saving(function (self $member): void {
            if ($member->exists && $member->isDirty('employee_number')) {
                throw new \LogicException('Employee identifiers are immutable.');
            }
            if (! $member->getRawOriginal('employee_number') && $member->joined_at) {
                $member->employee_number = \App\Services\TeamNumberService::employee($member->joined_at->year);
            }
        });
    }

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'is_published' => 'boolean', 'joined_at' => 'date'];
    }

    public function getEmployeeNumberAttribute($value): string
    {
        return $value ?: $this->legacy_employee_number;
    }

    public function getLegacyEmployeeNumberAttribute(): string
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
