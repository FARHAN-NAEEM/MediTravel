<?php

namespace App\Filament\Resources;

use App\Filament\Resources\Concerns\OwnerOnlyResource;
use App\Filament\Resources\TeamAboutSettingResource\Pages;
use App\Http\Middleware\EnsureOwner;
use App\Models\TeamAboutSetting;
use App\Support\AdminAccess;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class TeamAboutSettingResource extends Resource
{
    use OwnerOnlyResource;

    protected static ?string $model = TeamAboutSetting::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-office-2';

    protected static string|array $routeMiddleware = [EnsureOwner::class.':'.AdminAccess::MANAGE_SITE_SETTINGS_PERMISSION];

    public static function getNavigationGroup(): ?string
    {
        return __('team.management');
    }

    public static function getModelLabel(): string
    {
        return __('team.settings');
    }

    public static function getPluralModelLabel(): string
    {
        return __('team.settings');
    }

    public static function form(Form $form): Form
    {
        return $form->columns(2)->schema([
            Forms\Components\Textarea::make('intro')->label(__('team.intro').' (English)')->required()->maxLength(4000)->rows(5),
            Forms\Components\Textarea::make('intro_bn')->label(__('team.intro').' (বাংলা)')->required()->maxLength(4000)->rows(5),
            Forms\Components\Textarea::make('mission')->label(__('team.mission').' (English)')->required()->maxLength(4000)->rows(5),
            Forms\Components\Textarea::make('mission_bn')->label(__('team.mission').' (বাংলা)')->required()->maxLength(4000)->rows(5),
            Forms\Components\Textarea::make('vision')->label(__('team.vision').' (English)')->required()->maxLength(4000)->rows(5),
            Forms\Components\Textarea::make('vision_bn')->label(__('team.vision').' (বাংলা)')->required()->maxLength(4000)->rows(5),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            Tables\Columns\TextColumn::make('intro')->label(__('team.intro'))->limit(100),
            Tables\Columns\TextColumn::make('updated_at')->label(__('team.updated'))->dateTime(),
        ])->actions([
            Tables\Actions\EditAction::make()->label(__('team.edit')),
        ]);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageRecords::route('/')];
    }
}
