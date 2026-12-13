<?php

namespace App\Filament\Resources\TeamDesignationResource\Pages;

use App\Filament\Resources\TeamDesignationResource;
use Filament\Actions;

class ManageRecords extends \Filament\Resources\Pages\ManageRecords
{
    protected static string $resource = TeamDesignationResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()->label(__('team.create'))];
    }
}
