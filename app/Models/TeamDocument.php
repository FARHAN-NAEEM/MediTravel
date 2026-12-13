<?php

namespace App\Models;

use App\Models\Concerns\AuditsTeamChanges;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use LogicException;

class TeamDocument extends Model
{
    use AuditsTeamChanges;

    protected $guarded = ['id', 'token', 'snapshot', 'pdf_path', 'issued_by', 'issued_at', 'revoked_at', 'status', 'document_number'];

    protected function casts(): array
    {
        return ['snapshot' => 'array', 'expires_at' => 'date', 'period_from' => 'date', 'period_to' => 'date',
            'issued_at' => 'datetime', 'revoked_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::creating(function (self $document): void {
            $document->token = (string) Str::uuid();
            $document->status = 'draft';
            $document->document_number = \App\Services\TeamNumberService::document($document->type);
        });
        static::updating(function (self $document): void {
            $persistedStatus = static::whereKey($document->id)->value('status');
            if ($persistedStatus === 'draft') {
                if ($document->isDirty('type')) {
                    $document->document_number = \App\Services\TeamNumberService::document($document->type);
                } elseif ($document->isDirty('document_number')) {
                    throw new LogicException('Document identifiers are system assigned.');
                }
            }
            if ($persistedStatus !== 'draft'
                && array_diff(array_keys($document->getDirty()), ['status', 'revoked_at', 'revocation_reason', 'updated_at'])) {
                throw new LogicException('Issued documents are immutable.');
            }
            if ($persistedStatus !== 'draft' && $document->isDirty('status') && $document->status !== 'revoked') {
                throw new LogicException('Issued documents can only be revoked.');
            }
        });
        static::deleting(fn () => throw new LogicException('Revoke documents instead of deleting their history.'));
    }

    public function member()
    {
        return $this->belongsTo(TeamMember::class, 'team_member_id')->withTrashed();
    }

    public function getNumberAttribute(): string
    {
        return $this->document_number ?: 'AHC-'.strtoupper($this->type).'-'.str_pad((string) $this->id, 7, '0', STR_PAD_LEFT);
    }

    public function verificationStatus(): string
    {
        if ($this->status === 'revoked') {
            return 'revoked';
        }
        if ($this->status !== 'issued') {
            return 'draft';
        }
        if (! $this->member || $this->member->trashed() || ! $this->member->is_active) {
            return 'inactive';
        }

        return $this->expires_at?->endOfDay()->isPast() ? 'expired' : 'valid';
    }
}
