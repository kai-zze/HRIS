<?php

namespace App\Services\Concerns;

trait SanitizesCsvValues
{
    /**
     * Neutralize spreadsheet formula injection (CSV injection) while preserving numeric values.
     */
    protected function sanitizeCsvValue(mixed $value): mixed
    {
        if (! is_string($value) || $value === '') {
            return $value;
        }

        if (preg_match('/^[=+\-@\t\r]/', $value) === 1) {
            return "'".$value;
        }

        return $value;
    }
}
