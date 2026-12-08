<?php

namespace App\Http\Requests\Concerns;

trait NormalizesMobile
{
    /** Keep the last 10 digits so "+91 98765 43210" and "9876543210" are the same number. */
    protected function normalizeMobile(): void
    {
        if ($this->has('mobile') && is_string($this->input('mobile'))) {
            $digits = preg_replace('/\D/', '', $this->input('mobile'));
            $this->merge(['mobile' => $digits === '' ? null : substr($digits, -10)]);
        }
    }
}
