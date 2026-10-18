<?php

namespace App\Filament\Pages;

use App\Models\User;
use App\Services\SiteMaintenance;
use App\Support\AdminAccess;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class Maintenance extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-wrench-screwdriver';

    protected static ?string $navigationGroup = 'Site Settings';

    protected static ?string $navigationLabel = 'সাইট মেইনটেন্যান্স';

    protected static ?string $title = 'সাইট মেইনটেন্যান্স';

    protected static ?string $slug = 'maintenance';

    protected static string $view = 'filament.pages.maintenance';

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->is_active && $user->isOwner()
            && $user->can(AdminAccess::PANEL_PERMISSION)
            && $user->can(AdminAccess::MANAGE_SITE_SETTINGS_PERMISSION);
    }

    protected function getViewData(): array
    {
        return ['maintenance' => app(SiteMaintenance::class)->state()];
    }

    public function changeStateAction(): Action
    {
        return Action::make('changeState')
            ->label('অবস্থা পরিবর্তন করুন')
            ->icon('heroicon-o-adjustments-horizontal')
            ->modalHeading('মেইনটেন্যান্স অন / অফ')
            ->modalSubmitActionLabel('নিশ্চিত করে সংরক্ষণ')
            ->form([
                Toggle::make('enabled')->label('মেইনটেন্যান্স চালু')->required(),
                Textarea::make('message')->label('দর্শকদের জন্য বার্তা')->required()->maxLength(300)->rows(3),
                Textarea::make('reason')->label('পরিবর্তনের কারণ')->required()->maxLength(1000)->rows(2),
            ])
            ->fillForm(fn (): array => app(SiteMaintenance::class)->state())
            ->action(function (array $data): void {
                abort_unless(static::canAccess(), 403);
                abort_unless((int) session('admin_session_version', -1) === auth()->user()->session_version, 403);
                app(SiteMaintenance::class)->update(auth()->user(), $data);
                Notification::make()->success()
                    ->title($data['enabled'] ? 'মেইনটেন্যান্স চালু হয়েছে' : 'ওয়েবসাইট আবার চালু হয়েছে')
                    ->send();
            });
    }
}
