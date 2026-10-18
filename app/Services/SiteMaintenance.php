<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\User;
use App\Support\AdminAccess;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class SiteMaintenance
{
    public const KEY = 'site_maintenance';

    public const DEFAULT_MESSAGE = 'ওয়েবসাইটে রক্ষণাবেক্ষণের কাজ চলছে। অনুগ্রহ করে কিছুক্ষণ পর আবার চেষ্টা করুন।';

    public function state(): array
    {
        // Read from the database so every worker sees an on/off change immediately.
        $value = Setting::query()->where('key', self::KEY)->value('value');
        $state = $value === null ? ['enabled' => false] : json_decode($value, true);

        return [
            'enabled' => is_array($state) && is_bool($state['enabled'] ?? null) ? $state['enabled'] : true,
            'message' => is_string($state['message'] ?? null) ? $state['message'] : self::DEFAULT_MESSAGE,
            'updated_at' => $state['updated_at'] ?? null,
        ];
    }

    public function update(User $actor, array $data): void
    {
        $actor = $actor->fresh();
        abort_unless($actor && $actor->is_active && $actor->isOwner()
            && $actor->can(AdminAccess::PANEL_PERMISSION)
            && $actor->can(AdminAccess::MANAGE_SITE_SETTINGS_PERMISSION), 403);

        $data = Validator::make($data, [
            'enabled' => ['required', 'boolean'],
            'message' => ['required', 'string', 'max:300'],
            'reason' => ['required', 'string', 'max:1000'],
        ])->validate();

        DB::transaction(function () use ($actor, $data): void {
            $before = $this->state();
            $state = ['enabled' => (bool) $data['enabled'], 'message' => $data['message'],
                'updated_at' => now()->toIso8601String()];
            Setting::query()->updateOrCreate(['key' => self::KEY], [
                'value' => json_encode($state, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            ]);
            app(AdminActivityLogger::class)->log('site_maintenance_updated', $data['reason'], actor: $actor,
                metadata: ['before' => $before, 'after' => $state]);
        });
        cache()->forget('site_settings');
    }
}
