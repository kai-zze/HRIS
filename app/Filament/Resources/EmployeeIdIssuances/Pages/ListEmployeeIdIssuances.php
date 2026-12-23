<?php

namespace App\Filament\Resources\EmployeeIdIssuances\Pages;

use App\Filament\Resources\EmployeeIdIssuances\EmployeeIdIssuanceResource;
use App\Models\Employee;
use App\Models\User;
use App\Services\EmployeeIdCardService;
use App\Services\EntityContextService;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ListEmployeeIdIssuances extends ListRecords
{
    protected static string $resource = EmployeeIdIssuanceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('issueIdCard')
                ->label('Issue ID Card')
                ->icon('heroicon-o-identification')
                ->color('primary')
                ->modalHeading('Issue Employee ID Card')
                ->modalDescription('Generates a tracked portrait CR80 ID with attendance and public verification QR.')
                ->modalWidth('md')
                ->schema([
                    Select::make('employee_id')
                        ->label('Employee')
                        ->options(function (): array {
                            $query = Employee::query()
                                ->with('entity:id,short_name')
                                ->orderBy('last_name')
                                ->orderBy('first_name');

                            app(EntityContextService::class)->scopeQuery($query);

                            return $query->get()
                                ->mapWithKeys(fn (Employee $employee): array => [
                                    $employee->id => trim(sprintf(
                                        '%s — %s (%s)',
                                        $employee->employee_number,
                                        $employee->full_name,
                                        $employee->entity?->short_name ?? 'N/A',
                                    )),
                                ])
                                ->all();
                        })
                        ->searchable()
                        ->required(),
                    Toggle::make('reissue')
                        ->label('Replace existing active ID')
                        ->helperText('Revokes any active ID for this employee and issues a new serial number.'),
                    DatePicker::make('expires_at')
                        ->label('Valid Until (Optional)')
                        ->placeholder('No expiration')
                        ->minDate(today())
                        ->native(false),
                    Textarea::make('notes')
                        ->label('Internal Notes')
                        ->rows(2)
                        ->maxLength(500),
                ])
                ->action(function (array $data): StreamedResponse {
                    $user = Auth::user();
                    abort_unless($user instanceof User, 403);

                    $employee = Employee::withoutGlobalScopes()->findOrFail((int) $data['employee_id']);
                    $service = app(EmployeeIdCardService::class);
                    abort_unless($service->canManage($user, $employee), 403);

                    $issuance = $service->ensureIssuance(
                        $employee,
                        $user,
                        filled($data['expires_at'] ?? null) ? Carbon::parse($data['expires_at']) : null,
                        $data['notes'] ?? null,
                        (bool) ($data['reissue'] ?? false),
                    );

                    $service->markPrinted($issuance, $user);
                    $pdf = $service->makePdf($issuance);

                    return response()->streamDownload(
                        fn () => print ($pdf->output()),
                        'ID-Card-'.$issuance->serial_number.'.pdf',
                        ['Content-Type' => 'application/pdf'],
                    );
                }),
        ];
    }
}
