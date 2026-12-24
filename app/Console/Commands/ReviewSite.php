<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\BackupManager;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

#[Signature('sitio:revisar')]
#[Description('Revisa si está todo listo para abrir el sitio al público')]
class ReviewSite extends Command
{
    public const HEARTBEAT_KEY = 'scheduler-last-run';

    private const HEARTBEAT_MINUTES = 5;

    public function handle(BackupManager $backups): int
    {
        $isHttps = str_starts_with((string) config('app.url'), 'https://');

        $checks = [
            ['Modo producción', app()->isProduction(), 'Poné APP_ENV=production.'],
            ['Errores ocultos para el público', ! config('app.debug'), 'Poné APP_DEBUG=false.'],
            ['Base de datos MySQL', DB::connection()->getDriverName() !== 'sqlite', 'Corré php artisan base:pasar-a-mysql.'],
            ['Dominio con https', $isHttps, 'Poné en APP_URL el dominio final, con https.'],
            ['Sesiones solo por https', config('session.secure') === true, 'Poné SESSION_SECURE_COOKIE=true.'],
            ['Cobros con Mercado Pago', filled(config('services.mercadopago.access_token')), 'Falta MP_ACCESS_TOKEN.'],
            ['Avisos de Mercado Pago', filled(config('services.mercadopago.webhook_secret')), 'Falta MP_WEBHOOK_SECRET.'],
            ['Tareas programadas', $this->isSchedulerRunning(), 'No están corriendo. Mirá «Producción» en el README.'],
            ['Copia de seguridad de hoy', $backups->hasOneFromToday(), 'Corré php artisan copias:crear.'],
            ['Copias en otro lugar', filled(config('backup.copy_path')), 'Poné en BACKUP_COPY_PATH un disco externo o una carpeta sincronizada.'],
            ['Imágenes publicadas', is_dir(public_path('storage')), 'Corré php artisan storage:link.'],
            ['Sin usuarios de prueba', User::query()->where('email', 'like', '%@test.com')->orWhere('email', 'like', '%@example.%')->doesntExist(), 'Borrá los usuarios @test.com o @example.'],
        ];

        foreach ($checks as [$name, $isReady, $solution]) {
            $this->components->twoColumnDetail($name, $isReady ? '<fg=green>Listo</>' : "<fg=yellow>{$solution}</>");
        }

        $this->newLine();
        $this->line('  El comando no puede saber si las credenciales de Mercado Pago son de prueba o reales: confirmalo en Mercado Pago.');

        return collect($checks)->every(fn (array $check): bool => $check[1]) ? self::SUCCESS : self::FAILURE;
    }

    private function isSchedulerRunning(): bool
    {
        return (int) Cache::get(self::HEARTBEAT_KEY) >= now()->subMinutes(self::HEARTBEAT_MINUTES)->getTimestamp();
    }
}
