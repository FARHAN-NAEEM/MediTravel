<?php

namespace App\Filament\Resources;

use App\Filament\Resources\Concerns\OwnerOnlyResource;
use App\Filament\Resources\TeamDesignationResource\Pages;
use App\Http\Middleware\EnsureOwner;
use App\Models\TeamDesignation;
use App\Support\AdminAccess;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class TeamDesignationResource extends Resource
{
    use OwnerOnlyResource;

    protected static ?string $model = TeamDesignation::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static string|array $routeMiddleware = [EnsureOwner::class.':'.AdminAccess::MANAGE_SITE_SETTINGS_PERMISSION];

    public static function getNavigationGroup(): ?string
    {
        return __('team.management');
    }

    public static function getModelLabel(): string
    {
        return __('team.designations');
    }

    public static function getPluralModelLabel(): string
    {
        return __('team.designations');
    }

    public static function form(Form $form): Form
    {
        return $form->columns(2)->schema([
            Forms\Components\TextInput::make('name')->label(__('team.name').' (English)')->required()->maxLength(120),
            Forms\Components\TextInput::make('name_bn')->label(__('team.name').' (বাংলা)')->required()->maxLength(120),
            Forms\Components\Select::make('section')->label(__('team.section'))->options(TeamDesignation::sections())->required()->default('team'),
            Forms\Components\TextInput::make('sort_order')->label(__('team.order'))->numeric()->integer()->minValue(0)->required()->default(0),
            Forms\Components\Toggle::make('is_active')->label(__('team.active'))->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            Tables\Columns\TextColumn::make('name')->label(__('team.name').' (English)')->searchable(),
            Tables\Columns\TextColumn::make('name_bn')->label(__('team.name').' (বাংলা)')->searchable(),
            Tables\Columns\TextColumn::make('section')->label(__('team.section'))->formatStateUsing(fn ($state) => TeamDesignation::sections()[$state] ?? $state),
            Tables\Columns\TextColumn::make('sort_order')->label(__('team.order'))->sortable(),
            Tables\Columns\IconColumn::make('is_active')->label(__('team.active'))->boolean(),
        ])->defaultSort('sort_order')->actions([
            Tables\Actions\EditAction::make()->label(__('team.edit')),
            Tables\Actions\DeleteAction::make(),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageRecords::route('/')];
    }
}
