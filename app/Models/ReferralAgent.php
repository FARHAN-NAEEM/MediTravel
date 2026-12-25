<?php

namespace App\Models;

use App\Notifications\AgentPasswordReset;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class ReferralAgent extends Authenticatable
{
    use Notifiable;

    protected $guarded = ['id'];

    protected $hidden = ['password', 'remember_token', 'payment_details'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'is_active' => 'boolean', 'approved_at' => 'datetime', 'payment_details' => 'encrypted'];
    }

    public function creationAudit()
    {
        return $this->hasOne(ReferralAudit::class, 'agent_id')
            ->ofMany(['id' => 'min'], fn (Builder $audit) => $audit->where('action', 'agent_created'));
    }

    public function scopeManagedBy(Builder $query, User $user): Builder
    {
        return $user->isOwner() ? $query : $query->whereHas('creationAudit', fn (Builder $audit) => $audit->where('actor_id', $user->id));
    }

    public function statusAudit()
    {
        return $this->hasOne(ReferralAudit::class, 'agent_id')
            ->ofMany(['id' => 'max'], fn (Builder $audit) => $audit->whereIn('action', ['agent_activated', 'agent_deactivated']));
    }

    // Scope to managedBy() before using this transition check.
    public function canToggleStatus(User $actor): bool
    {
        return $actor->isOwner() || $this->is_active || ! $this->approved_at
            || ($this->statusAudit?->action === 'agent_deactivated' && $this->statusAudit->actor_id === $actor->id);
    }

    public function cases()
    {
        return $this->hasMany(ReferralCase::class, 'agent_id');
    }

    public function rules()
    {
        return $this->hasMany(ReferralCommissionRule::class, 'agent_id');
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notifyNow(new AgentPasswordReset($token));
    }
}
