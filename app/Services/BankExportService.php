<?php

namespace App\Services;

use App\Models\PayrollRun;
use App\Services\Concerns\SanitizesCsvValues;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BankExportService
{
    use SanitizesCsvValues;

    /**
     * Generate BDO/BPI standard batch payroll CSV stream.
     */
    public function exportPayrollRunCsv(PayrollRun $run): StreamedResponse
    {
        $filename = sprintf(
            'BANK-PAYROLL-%s-%s.csv',
            $run->entity?->code ?? 'KM100',
            $run->payout_date?->format('Ymd') ?? now()->format('Ymd')
        );

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $callback = function () use ($run) {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, [
                'Entity Code',
                'Employee Number',
                'Employee Name',
                'Bank Name',
                'Bank Account Number',
                'Net Amount (PHP)',
                'Payment Description',
                'Payout Date',
            ]);

            $run->items()
                ->with(['employee' => fn ($query) => $query->withTrashed()->with('entity')])
                ->chunkById(500, function ($items) use ($handle, $run) {
                    foreach ($items as $item) {
                        $employee = $item->employee;
                        $fullName = $employee
                            ? trim(sprintf('%s, %s %s', $employee->last_name, $employee->first_name, $employee->suffix ?? ''))
                            : 'Deleted Employee';

                        fputcsv($handle, [
                            $this->sanitizeCsvValue($employee?->entity?->code ?? ''),
                            $this->sanitizeCsvValue($employee?->employee_number ?? 'N/A'),
                            $this->sanitizeCsvValue($fullName),
                            $this->sanitizeCsvValue($item->bank_name ?: 'BDO Unibank'),
                            $this->sanitizeCsvValue($item->bank_account_number ?: 'N/A'),
                            number_format((float) $item->net_pay, 2, '.', ''),
                            $this->sanitizeCsvValue($run->name),
                            $run->payout_date?->format('Y-m-d') ?? '',
                        ]);
                    }
                });

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }
}
