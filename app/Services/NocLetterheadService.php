<?php

namespace App\Services;

use App\Models\ContactChannel;
use App\Models\OfficeLocation;
use App\Models\TeamAboutSetting;

class NocLetterheadService
{
    public function snapshot(): array
    {
        // Read the footer's records directly so issuance never uses stale cached contacts.
        $settings = TeamAboutSetting::find(1);
        $channels = ContactChannel::active()->ordered()->get();
        $phones = $channels->where('type', 'phone');
        $selected = collect($settings?->noc_phone_ids ?? []);
        $phones = $selected->isEmpty() ? $phones->take(2) : $selected
            ->map(fn ($id) => $phones->firstWhere('id', $id))->filter()->take(2);
        $availableEmails = $channels->where('type', 'email');
        $emails = collect();
        foreach (['general_enquiries' => $settings?->noc_general_email_id, 'partnerships' => $settings?->noc_partnership_email_id] as $role => $id) {
            if ($email = $availableEmails->firstWhere('id', $id)) {
                $emails->put($email->id, [
                    'label' => trans('team.'.$role, [], 'en'),
                    'label_bn' => trans('team.'.$role, [], 'bn'), 'value' => $email->value,
                ]);
            }
        }
        // With no explicit selection, retain the existing channel labels, not invented roles.
        if (! $settings?->noc_general_email_id && ! $settings?->noc_partnership_email_id) {
            $emails = $availableEmails->take(2)->map(fn ($email) => $email->only(['label', 'label_bn', 'value']));
        }

        return [
            'website' => rtrim(config('app.url'), '/'),
            'phones' => $phones->pluck('value')->values()->all(),
            'emails' => $emails->values()->all(),
            'offices' => OfficeLocation::active()->ordered()->get()->map(fn ($office) => $office->only([
                'name', 'name_bn', 'district', 'district_bn', 'address', 'address_bn', 'phone',
            ]))->all(),
        ];
    }
}
