<?php

namespace App\Filament\Resources;

use App\Filament\Resources\Concerns\OwnerOnlyResource;
use App\Filament\Resources\TeamDocumentResource\Pages;
use App\Http\Middleware\EnsureOwner;
use App\Models\TeamDocument;
use App\Services\TeamDocumentService;
use App\Support\AdminAccess;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class TeamDocumentResource extends Resource
{
    use OwnerOnlyResource;

    protected static ?string $model = TeamDocument::class;

    protected static ?string $navigationIcon = 'heroicon-o-identification';

    protected static string|array $routeMiddleware = [EnsureOwner::class.':'.AdminAccess::MANAGE_SITE_SETTINGS_PERMISSION];

    public static function getNavigationGroup(): ?string
    {
        return __('team.management');
    }

    public static function getModelLabel(): string
    {
        return __('team.documents');
    }

    public static function getPluralModelLabel(): string
    {
        return __('team.documents');
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return static::canViewAny() && $record->status === 'draft';
    }

    public static function form(Form $form): Form
    {
        return $form->columns(2)->schema(static::documentFields());
    }

    public static function documentFields(): array
    {
        return [
            Forms\Components\Select::make('team_member_id')->label(__('team.employee'))
                ->relationship('member', 'name', fn ($query) => $query->whereNull('team_members.deleted_at')->where('is_active', true))
                ->searchable()->preload()->required(),
            Forms\Components\Select::make('type')->label(__('team.type'))->options(['id_card' => __('team.id_card'), 'noc' => __('team.noc')])->default('id_card')->required()->live(),
            Forms\Components\Select::make('locale')->label(__('team.language'))->options(['bn' => 'বাংলা', 'en' => 'English'])->default('en')->required(),
            Forms\Components\DatePicker::make('expires_at')->label(__('team.expiry'))->minDate(today()),
            Forms\Components\TextInput::make('recipient')->label(__('team.recipient'))->maxLength(200)->required(fn (Get $get) => $get('type') === 'noc')->visible(fn (Get $get) => $get('type') === 'noc'),
            Forms\Components\TextInput::make('purpose')->label(__('team.purpose'))->maxLength(200)->required(fn (Get $get) => $get('type') === 'noc')->visible(fn (Get $get) => $get('type') === 'noc'),
            Forms\Components\DatePicker::make('period_from')->label(__('team.period_from'))->requiredWith('period_to')->visible(fn (Get $get) => $get('type') === 'noc'),
            Forms\Components\DatePicker::make('period_to')->label(__('team.period_to'))->requiredWith('period_from')->afterOrEqual('period_from')->visible(fn (Get $get) => $get('type') === 'noc'),
            Forms\Components\Textarea::make('statement')->label(__('team.statement'))->maxLength(6000)->rows(8)->columnSpanFull()->required(fn (Get $get) => $get('type') === 'noc')->visible(fn (Get $get) => $get('type') === 'noc'),
            Forms\Components\TextInput::make('signatory')->label(__('team.signatory'))->required()->maxLength(120),
            Forms\Components\TextInput::make('signatory_designation')->label(__('team.signatory_designation'))->required()->maxLength(120),
            Forms\Components\FileUpload::make('signature_path')->label(__('team.signature'))->disk('local')->visibility('private')->directory('team/signatures')->image()->acceptedFileTypes(['image/jpeg', 'image/png'])->maxSize(1024)->required(),
            Forms\Components\FileUpload::make('seal_path')->label(__('team.seal'))->disk('local')->visibility('private')->directory('team/seals')->image()->acceptedFileTypes(['image/jpeg', 'image/png'])->maxSize(1024),
        ];
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            Tables\Columns\TextColumn::make('number')->label(__('team.number')),
            Tables\Columns\TextColumn::make('member.name')->label(__('team.employee'))->searchable(),
            Tables\Columns\TextColumn::make('type')->label(__('team.type'))->formatStateUsing(fn ($state) => __('team.'.$state)),
            Tables\Columns\TextColumn::make('locale')->label(__('team.language')),
            Tables\Columns\TextColumn::make('status')->label(__('team.status'))->badge()->formatStateUsing(fn ($state) => __('team.'.$state)),
            Tables\Columns\TextColumn::make('issued_at')->label(__('team.issue_date'))->dateTime(),
        ])->defaultSort('id', 'desc')->filters([
            Tables\Filters\SelectFilter::make('team_member_id')->label(__('team.employee'))->relationship('member', 'name')->searchable()->preload(),
            Tables\Filters\SelectFilter::make('status')->label(__('team.status'))->options(['draft' => __('team.draft'), 'issued' => __('team.issued'), 'revoked' => __('team.revoked')]),
        ])->actions([
            Tables\Actions\EditAction::make()->label(__('team.edit')),
            Tables\Actions\Action::make('preview')->label(__('team.preview'))->icon('heroicon-o-eye')->url(fn ($record) => route('team.documents.preview', $record))->openUrlInNewTab()->visible(fn ($record) => $record->status === 'draft'),
            Tables\Actions\Action::make('issue')->label(__('team.issue'))->icon('heroicon-o-check-badge')->requiresConfirmation()->modalDescription(__('team.issue_confirm'))
                ->visible(fn ($record) => $record->status === 'draft')
                ->action(function (TeamDocument $record): void {
                    app(TeamDocumentService::class)->issue($record);
                    Notification::make()->title(__('team.issue_success'))->success()->send();
                }),
            Tables\Actions\Action::make('download')->label(__('team.download'))->icon('heroicon-o-arrow-down-tray')
                ->url(fn ($record) => route('team.documents.download', $record))->visible(fn ($record) => $record->status === 'issued'),
            Tables\Actions\Action::make('revoke')->label(__('team.revoke'))->color('danger')->icon('heroicon-o-no-symbol')
                ->visible(fn ($record) => $record->status === 'issued')->requiresConfirmation()
                ->form([Forms\Components\Textarea::make('reason')->label(__('team.reason'))->required()->maxLength(255)])
                ->action(function (TeamDocument $record, array $data): void {
                    app(TeamDocumentService::class)->revoke($record, $data['reason']);
                    Notification::make()->title(__('team.revoke_success'))->success()->send();
                }),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageRecords::route('/')];
    }
}
