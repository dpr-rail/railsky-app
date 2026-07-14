<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\UpdateCheckerService;
use Filament\Notifications\Actions\Action as NotificationAction;
use Filament\Notifications\Notification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class CheckForUpdates extends Command
{
    protected $signature = 'railsky:check-updates';

    protected $description = 'Check GitHub Releases for a newer Railsky version and notify admins';

    protected const LAST_NOTIFIED_KEY = 'railsky:last_notified_version';

    public function handle(UpdateCheckerService $checker): int
    {
        $update = $checker->refreshCache();

        if ($update === null) {
            $this->info('Railsky is up to date.');

            return Command::SUCCESS;
        }

        $this->info("New Railsky version available: {$update['version']}");

        if (Cache::get(self::LAST_NOTIFIED_KEY) === $update['version']) {
            $this->line('Admins already notified about this version.');

            return Command::SUCCESS;
        }

        $this->notifyAdmins($update);
        Cache::put(self::LAST_NOTIFIED_KEY, $update['version'], now()->addMonth());

        return Command::SUCCESS;
    }

    protected function notifyAdmins(array $update): void
    {
        $admins = User::whereHas('roles', function ($query) {
            $query->where('name', 'tenant_admin');
        })->get();

        $body = $update['has_core']
            ? __('railsky.notifications.update_available_body_core', ['version' => $update['version']])
            : (empty($update['matches_active'])
                ? __('railsky.notifications.update_available_body_generic', ['version' => $update['version']])
                : __('railsky.notifications.update_available_body_modules', [
                    'version' => $update['version'],
                    'modules' => implode(', ', $update['matches_active']),
                ]));

        foreach ($admins as $admin) {
            Notification::make()
                ->warning()
                ->title(__('railsky.notifications.update_available_title', ['version' => $update['version']]))
                ->body($body)
                ->actions([
                    NotificationAction::make('view')
                        ->label(__('railsky.notifications.update_available_action'))
                        ->url($update['url'])
                        ->openUrlInNewTab()
                        ->button()
                        ->markAsRead(),
                ])
                ->persistent()
                ->sendToDatabase($admin);
        }
    }
}
