<?php

namespace App\Filament\Resources\TeamAboutSettingResource\Pages;

use App\Filament\Resources\TeamAboutSettingResource;

class ManageRecords extends \Filament\Resources\Pages\ManageRecords
{
    protected static string $resource = TeamAboutSettingResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
