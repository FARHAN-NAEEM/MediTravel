<?php

namespace App\Filament\Resources\TeamDocumentResource\Pages;

use App\Filament\Resources\TeamDocumentResource;
use Filament\Actions;

class ManageRecords extends \Filament\Resources\Pages\ManageRecords
{
    protected static string $resource = TeamDocumentResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()->label(__('team.create'))];
    }
}
