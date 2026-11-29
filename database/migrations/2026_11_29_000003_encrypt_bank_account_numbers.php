<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Throwable;

return new class extends Migration
{
    private array $tables = ['salary_structures', 'payroll_items'];

    public function up(): void
    {
        $this->transform(fn (string $value) => Crypt::encryptString($value));
    }

    public function down(): void
    {
        $this->transform(fn (string $value) => Crypt::decryptString($value));
    }

    private function transform(callable $mapper): void
    {
        foreach ($this->tables as $table) {
            if (! DB::getSchemaBuilder()->hasColumn($table, 'bank_account_number')) {
                continue;
            }

            DB::table($table)
                ->select('id', 'bank_account_number')
                ->whereNotNull('bank_account_number')
                ->orderBy('id')
                ->chunkById(200, function ($rows) use ($table, $mapper) {
                    foreach ($rows as $row) {
                        $value = (string) $row->bank_account_number;

                        if ($value === '') {
                            continue;
                        }

                        if ($this->isEncrypted($value)) {
                            continue;
                        }

                        try {
                            DB::table($table)
                                ->where('id', $row->id)
                                ->update(['bank_account_number' => $mapper($value)]);
                        } catch (Throwable) {
                            // Leave unreadable values untouched.
                        }
                    }
                });
        }
    }

    private function isEncrypted(string $value): bool
    {
        try {
            Crypt::decryptString($value);

            return true;
        } catch (Throwable) {
            return false;
        }
    }
};
