<?php

namespace App\Services\General\Concerns;

use App\Services\General\LocalContextProvider;

/**
 * Opsional: pemakaian eksplisit di StudentLifeService.
 *
 *   class StudentLifeService {
 *       use \App\Services\General\Concerns\UsesGeneralContext;
 *
 *       public function coach(string $prompt): string {
 *           $prompt = $this->withGeneralContext($prompt);   // 0 token tambahan
 *           ...
 *       }
 *   }
 */
trait UsesGeneralContext
{
    protected function generalContext(): LocalContextProvider
    {
        return app(LocalContextProvider::class);
    }

    protected function withGeneralContext(string $prompt, ?int $maxChars = null): string
    {
        return $this->generalContext()->attach($prompt, $maxChars ?? (int) config('general.coach.max_chars', 900));
    }

    protected function generalSummaryLine(): string
    {
        try {
            return $this->generalContext()->summaryLine();
        } catch (\Throwable) {
            return 'Status server: data belum tersedia.';
        }
    }
}
