<?php

namespace App\Filament\Orders\Pages;

use App\Models\DiningTable;
use App\Models\TableSession;
use App\Services\TableAccess;
use App\Services\TableSessionManager;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

/**
 * Tables of the restaurant: open them, hand out the code and see what each person ordered.
 */
class TablesBoard extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static ?string $navigationLabel = 'Mesas';

    protected static ?string $title = 'Mesas';

    protected static ?string $slug = 'mesas';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.orders.tables';

    public static function canAccess(): bool
    {
        return Gate::allows('viewAny', TableSession::class);
    }

    public function openTableAction(): Action
    {
        return Action::make('openTable')
            ->label('Abrir mesa')
            ->icon(Heroicon::OutlinedLockOpen)
            ->authorize(fn (): bool => Gate::allows('create', TableSession::class))
            ->action(function (array $arguments, TableSessionManager $sessions): void {
                $table = DiningTable::query()->active()->findOrFail($arguments['table']);
                $session = $sessions->open($table, auth()->user());

                Notification::make()->success()->title("{$table->name()} abierta. Código: {$session->code}")->send();
            });
    }

    public function renewCodeAction(): Action
    {
        return Action::make('renewCode')
            ->label('Código nuevo')
            ->link()
            ->requiresConfirmation()
            ->modalHeading('Generar un código nuevo')
            ->modalDescription('El código anterior deja de servir para entrar. Los clientes que ya entraron siguen conectados.')
            ->action(function (array $arguments, TableSessionManager $sessions): void {
                $session = $this->openSession($arguments);

                if ($session) {
                    Gate::authorize('renewCode', $session);
                    $sessions->renewCode($session);
                }
            });
    }

    public function viewAccountsAction(): Action
    {
        return Action::make('viewAccounts')
            ->label('Ver cuentas')
            ->color('gray')
            ->modalHeading(fn (array $arguments): string => 'Cuentas de la '.DiningTable::query()->find($arguments['table'])?->name())
            ->modalContent(fn (array $arguments): View => view('filament.orders.accounts', [
                'guests' => $this->openSession($arguments)?->guests()->with('billableOrders.items')->orderBy('id')->get() ?? collect(),
            ]))
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Cerrar');
    }

    public function closeTableAction(): Action
    {
        return Action::make('closeTable')
            ->label('Cerrar mesa')
            ->color('danger')
            ->link()
            ->requiresConfirmation()
            ->modalHeading(fn (array $arguments): string => 'Cerrar la '.DiningTable::query()->find($arguments['table'])?->name())
            ->modalDescription(fn (array $arguments): string => $this->closingSummary($this->openSession($arguments)))
            ->modalSubmitActionLabel('Sí, cerrar mesa')
            ->modalCancelActionLabel('Volver')
            ->action(function (array $arguments, TableSessionManager $sessions): void {
                $session = $this->openSession($arguments);

                if (! $session) {
                    return;
                }

                try {
                    $sessions->close($session, auth()->user());
                } catch (AuthorizationException) {
                    Notification::make()->danger()->title('La mesa tiene consumo. La tiene que cerrar caja.')->send();

                    return;
                }

                Notification::make()->success()->title("{$session->table->name()} cerrada.")->send();
            });
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $access = app(TableAccess::class);

        return [
            'sectors' => $this->tables()->groupBy('sector'),
            'isBlocked' => fn (DiningTable $table): bool => $access->isBlocked($table),
        ];
    }

    /**
     * Active tables, plus any other that was left open.
     *
     * @return Collection<int, DiningTable>
     */
    private function tables(): Collection
    {
        return DiningTable::query()
            ->where(fn ($query) => $query->where('is_active', true)->orWhereHas('openSession'))
            ->with(['openSession' => fn ($query) => $query
                ->withCount(['guests', 'pendingOrders'])
                ->withSum('billableOrders as consumption', 'total')])
            ->orderBy('number')
            ->get();
    }

    /**
     * @param  array<string, mixed>  $arguments
     */
    private function openSession(array $arguments): ?TableSession
    {
        return TableSession::query()
            ->where('dining_table_id', $arguments['table'])
            ->where('is_open', true)
            ->with('table')
            ->first();
    }

    private function closingSummary(?TableSession $session): string
    {
        if (! $session) {
            return 'La mesa ya está cerrada.';
        }

        $consumption = Money::format(Money::toCents($session->billableOrders()->sum('total')));
        $pending = $session->pendingOrders()->count();

        return "Consumo: {$consumption}. "
            .($pending > 0 ? "Atención: hay {$pending} sin entregar. " : '')
            .'El código deja de servir y los clientes ya no pueden pedir.';
    }
}
