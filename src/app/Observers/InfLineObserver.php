<?php

namespace App\Observers;

use App\Models\InfLine;
use Illuminate\Support\Facades\Cache;

class InfLineObserver
{
    public function created(InfLine $line): void
    {
        $this->clearCache();
    }

    public function updated(InfLine $line): void
    {
        $this->clearCache();
    }

    public function deleted(InfLine $line): void
    {
        $this->clearCache();
    }

    public function restored(InfLine $line): void
    {
        $this->clearCache();
    }

    private function clearCache(): void
    {
        Cache::forget('inf_lines_all_active');
    }
}
