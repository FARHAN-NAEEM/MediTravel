<?php

namespace App\Filament\Resources;

use App\Filament\Resources\Concerns\OwnerOnlyResource;
use App\Filament\Resources\TeamMemberResource\Pages;
use App\Http\Middleware\EnsureOwner;
use App\Models\TeamDocument;
use App\Models\TeamMember;
use App\Support\AdminAccess;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class TeamMemberResource extends Resource
{
    use OwnerOnlyResource;

    protected static ?string $model = TeamMember::class;

    protected static ?string $navigationIcon = 'heroicon-o-user-group';

    protected static string|array $routeMiddleware = [EnsureOwner::class.':'.AdminAccess::MANAGE_SITE_SETTINGS_PERMISSION];

    public static function getNavigationGroup(): ?string
    {
        return __('team.management');
    }

    public static function getModelLabel(): string
    {
        return __('team.members');
    }

    public static function getPluralModelLabel(): string
    {
        return __('team.members');
    }

    public static function form(Form $form): Form
    {
        return $form->columns(2)->schema([
            Forms\Components\TextInput::make('name')->label(__('team.name').' (English)')->required()->maxLength(80),
            Forms\Components\TextInput::make('name_bn')->label(__('team.name').' (বাংলা)')->required()->maxLength(80),
            Forms\Components\Select::make('team_designation_id')->label(__('team.designation'))->relationship('designation', 'name')->searchable()->preload()->required(),
            Forms\Components\Select::make('additionalDesignations')->label(__('team.additional'))->relationship('additionalDesignations', 'name')->multiple()->preload()->searchable(),
            Forms\Components\TextInput::make('founder_title')->label(__('team.founder').' (English)')->maxLength(100),
            Forms\Components\TextInput::make('founder_title_bn')->label(__('team.founder').' (বাংলা)')->maxLength(100),
            Forms\Components\FileUpload::make('photo')->label(__('team.photo'))->disk('local')->directory('team/photos')->visibility('private')->image()->acceptedFileTypes(['image/jpeg', 'image/png'])->maxSize(2048)->imageEditor()->imageResizeMode('cover')->imageCropAspectRatio('1:1')->imageResizeTargetWidth(640)->imageResizeTargetHeight(640)->required(),
            Forms\Components\DatePicker::make('joined_at')->label(__('team.joined'))->required()->maxDate(now()),
            Forms\Components\Textarea::make('summary')->label(__('team.summary').' (English)')->required()->maxLength(500)->rows(3),
            Forms\Components\Textarea::make('summary_bn')->label(__('team.summary').' (বাংলা)')->required()->maxLength(500)->rows(3),
            Forms\Components\Textarea::make('biography')->label(__('team.biography').' (English)')->maxLength(10000)->rows(6),
            Forms\Components\Textarea::make('biography_bn')->label(__('team.biography').' (বাংলা)')->maxLength(10000)->rows(6),
            Forms\Components\TextInput::make('sort_order')->label(__('team.order'))->numeric()->integer()->minValue(0)->default(0)->required(),
            Forms\Components\Toggle::make('is_active')->label(__('team.active'))->default(true),
            Forms\Components\Toggle::make('is_published')->label(__('team.published'))->default(false),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            Tables\Columns\TextColumn::make('employee_number')->label(__('team.employee_id')),
            Tables\Columns\TextColumn::make('name')->label(__('team.name'))->searchable(['name', 'name_bn']),
            Tables\Columns\TextColumn::make('designation.name')->label(__('team.designation')),
            Tables\Columns\IconColumn::make('is_active')->label(__('team.active'))->boolean(),
            Tables\Columns\IconColumn::make('is_published')->label(__('team.published'))->boolean(),
        ])->defaultSort('sort_order')->filters([Tables\Filters\TrashedFilter::make()])->actions([
            Tables\Actions\EditAction::make()->label(__('team.edit')),
            Tables\Actions\Action::make('createDocument')->label(__('team.create').' '.__('team.documents'))->icon('heroicon-o-document-plus')
                ->visible(fn (TeamMember $record) => ! $record->trashed() && $record->is_active)
                ->form(fn (Form $form) => $form->model(TeamDocument::class)->schema(TeamDocumentResource::documentFields()))
                ->fillForm(fn (TeamMember $record) => ['team_member_id' => $record->id, 'type' => 'id_card', 'locale' => app()->getLocale()])
                ->action(function (array $data, $livewire): void {
                    TeamDocument::create($data);
                    $livewire->redirect(TeamDocumentResource::getUrl('index'));
                }),
            Tables\Actions\Action::make('documents')->label(__('team.documents'))->icon('heroicon-o-identification')
                ->url(fn (TeamMember $record) => TeamDocumentResource::getUrl('index', ['tableFilters' => ['team_member_id' => ['value' => $record->id]]])),
            Tables\Actions\DeleteAction::make()->label(__('team.archive')),
            Tables\Actions\RestoreAction::make()->label(__('team.restore')),
        ]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function canRestore($record): bool
    {
        return static::canViewAny();
    }

    public static function canForceDelete($record): bool
    {
        return false;
    }

    public static function canForceDeleteAny(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageRecords::route('/')];
    }
}
