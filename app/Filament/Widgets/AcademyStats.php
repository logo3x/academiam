<?php

namespace App\Filament\Widgets;

use App\Enums\CertificateStatus;
use App\Enums\OrderStatus;
use App\Enums\RequestStatus;
use App\Filament\Resources\CustomerRequests\CustomerRequestResource;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\Certificate;
use App\Models\CustomerRequest;
use App\Models\Enrollment;
use App\Models\Order;
use App\Support\Money;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class AcademyStats extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    public static function canView(): bool
    {
        return auth()->user()?->isAdmin() === true;
    }

    protected function getColumns(): int|array
    {
        return ['default' => 1, 'sm' => 2, 'xl' => 3];
    }

    protected function getStats(): array
    {
        $monthStart = now()->startOfMonth();
        $openRequests = CustomerRequest::query()->where('status', RequestStatus::Open);
        $overdue = (clone $openRequests)->where('due_on', '<', today())->count();

        $failedJobs = app('queue.failer')->count();

        $toVerify = Order::query()->where('status', OrderStatus::UnderReview)->count();

        return array_filter([
            Stat::make('Transferencias por verificar', $toVerify)
                ->description($toVerify ? 'Hay estudiantes esperando el acceso' : 'Estás al día')
                ->color($toVerify ? 'warning' : 'gray')
                ->url(OrderResource::getUrl('index', ['filters' => ['status' => ['values' => [OrderStatus::UnderReview->value]]]])),
            Stat::make('Ventas del mes', Money::format((int) Order::query()->where('status', OrderStatus::Paid)->where('paid_at', '>=', $monthStart)->sum('total'))),
            Stat::make('Matrículas nuevas', Enrollment::query()->where('created_at', '>=', $monthStart)->count()),
            Stat::make('Constancias emitidas', Certificate::query()->where('status', CertificateStatus::Valid)->where('issued_at', '>=', $monthStart)->count()),
            Stat::make('Solicitudes por responder', $openRequests->count())
                ->description($overdue ? "{$overdue} fuera de plazo" : 'Ninguna fuera de plazo')
                ->color($overdue ? 'danger' : 'gray')
                ->url(CustomerRequestResource::getUrl()),
            $failedJobs ? Stat::make('Correos sin enviar', $failedJobs)->description('Revisa la configuración del correo')->color('danger') : null,
        ]);
    }
}
