<?php

namespace App\Filament\Pages;

use App\Exceptions\BackupException;
use App\Services\BackupManager;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class Backups extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    protected static string|UnitEnum|null $navigationGroup = 'Configuración';

    protected static ?string $navigationLabel = 'Copias de seguridad';

    protected static ?string $title = 'Copias de seguridad';

    protected static ?string $slug = 'copias';

    protected string $view = 'filament.backups';

    /**
     * @return list<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('create')
                ->label('Hacer una copia ahora')
                ->icon(Heroicon::OutlinedPlus)
                ->action(function (BackupManager $backups): void {
                    try {
                        $backups->create();
                    } catch (BackupException $exception) {
                        report($exception);
                        Notification::make()->danger()->title($exception->getMessage())->persistent()->send();

                        return;
                    }

                    Notification::make()->success()->title('Copia guardada.')->send();
                }),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return ['backups' => app(BackupManager::class)->all(), 'copyPath' => config('backup.copy_path')];
    }
}
