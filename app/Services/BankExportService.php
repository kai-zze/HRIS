<?php

namespace App\Services;

use App\Models\PayrollRun;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BankExportService
{
    /**
     * Generate BDO/BPI standard batch payroll CSV stream.
     */
    public function exportPayrollRunCsv(PayrollRun $run): StreamedResponse
    {
        $filename = sprintf(
            'BANK-PAYROLL-%s-%s.csv',
            $run->entity->code ?? 'KM100',
            $run->payout_date->format('Ymd')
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
                ->with(['employee.entity'])
                ->chunkById(500, function ($items) use ($handle, $run) {
                    foreach ($items as $item) {
                        fputcsv($handle, [
                            $this->sanitize($item->employee->entity->code ?? ''),
                            $this->sanitize($item->employee->employee_number),
                            $this->sanitize(sprintf(
                                '%s, %s %s',
                                $item->employee->last_name,
                                $item->employee->first_name,
                                $item->employee->suffix ?? ''
                            )),
                            $this->sanitize($item->bank_name ?: 'BDO Unibank'),
                            $this->sanitize($item->bank_account_number ?: 'N/A'),
                            number_format((float) $item->net_pay, 2, '.', ''),
                            $this->sanitize($run->name),
                            $run->payout_date->format('Y-m-d'),
                        ]);
                    }
                });

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Neutralize CSV formula injection in text fields.
     */
    private function sanitize(?string $value): string
    {
        $value = (string) $value;

        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }
}
