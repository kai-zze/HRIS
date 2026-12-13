<?php

namespace App\Filament\Actions;

use App\Models\Employee;
use App\Models\User;
use App\Services\EmployeeIdCardService;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

class IssueEmployeeIdCardAction
{
    public static function make(): Action
    {
        return Action::make('issueIdCard')
            ->label('ID Card')
            ->icon('heroicon-o-identification')
            ->color('primary')
            ->visible(function (Employee $record): bool {
                $user = Auth::user();

                return $user instanceof User
                    && app(EmployeeIdCardService::class)->canManage($user, $record);
            })
            ->modalHeading(fn (Employee $record): string => "Issue ID Card — {$record->full_name}")
            ->modalDescription('Generates a tracked portrait CR80 ID with attendance and public verification QR.')
            ->modalWidth('md')
            ->schema([
                Toggle::make('reissue')
                    ->label('Replace existing active ID')
                    ->helperText('Enable this to revoke the current active ID and issue a new serial number.')
                    ->visible(fn (Employee $record): bool => app(EmployeeIdCardService::class)->activeIssuance($record) !== null),
                DatePicker::make('expires_at')
                    ->label('Valid Until')
                    ->default(fn (): string => now()->addYear()->toDateString())
                    ->required()
                    ->native(false),
                Textarea::make('notes')
                    ->label('Internal Notes')
                    ->rows(2)
                    ->maxLength(500),
            ])
            ->action(function (Employee $record, array $data): StreamedResponse {
                $user = Auth::user();

                abort_unless($user instanceof User, 403);

                $service = app(EmployeeIdCardService::class);
                $issuance = $service->ensureIssuance(
                    $record,
                    $user,
                    Carbon::parse($data['expires_at']),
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
            });
    }
}
