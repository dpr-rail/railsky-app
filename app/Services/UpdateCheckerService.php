<?php

namespace App\Services;

use App\Models\Settings;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Checks GitHub Releases for a newer Railsky version than what's locally
 * installed (config('railsky.version')). Read-only — never applies updates,
 * only surfaces a notice (topbar badge, database notification, About page).
 *
 * Release notes are expected to tag each bullet with the same module/feature
 * codes used by installed_modules/ModuleAccessService, e.g.:
 *   - [core] Security fix in session handling
 *   - [training_management] New learning-unit-type field
 * This lets the checker report which locally active modules are affected,
 * without a separate manifest file or extra network request.
 */
class UpdateCheckerService
{
    protected const CACHE_KEY = 'railsky:latest_release';

    public function checkForUpdate(): ?array
    {
        $repo = config('railsky.github_repo');
        $currentVersion = config('railsky.version');

        try {
            $response = Http::acceptJson()
                ->timeout(5)
                ->get("https://api.github.com/repos/{$repo}/releases/latest");

            if (! $response->successful()) {
                return null;
            }

            $release = $response->json();
            $latestVersion = ltrim($release['tag_name'] ?? '', 'v');

            if ($latestVersion === '' || version_compare($latestVersion, $currentVersion, '<=')) {
                return null;
            }

            $body = (string) ($release['body'] ?? '');
            $affectedCodes = $this->extractModuleCodes($body);
            $activeCodes = array_merge(
                Settings::current()->getActiveModules(),
                Settings::current()->getActiveFeatures(),
            );

            $hasCore = in_array('core', $affectedCodes, true);
            $matchesActive = array_values(array_intersect($affectedCodes, $activeCodes));

            return [
                'version' => $latestVersion,
                'url' => $release['html_url'] ?? "https://github.com/{$repo}/releases/latest",
                'body' => $body,
                'published_at' => $release['published_at'] ?? null,
                'affected_codes' => $affectedCodes,
                'matches_active' => $matchesActive,
                'has_core' => $hasCore,
            ];
        } catch (\Throwable $e) {
            Log::warning('Railsky update check failed', ['error' => $e->getMessage()]);

            return null;
        }
    }

    public function getCachedUpdate(): ?array
    {
        return Cache::get(self::CACHE_KEY);
    }

    public function refreshCache(): ?array
    {
        $result = $this->checkForUpdate();

        if ($result === null) {
            Cache::forget(self::CACHE_KEY);
        } else {
            Cache::put(self::CACHE_KEY, $result, now()->addDay());
        }

        return $result;
    }

    /**
     * Extract `[code]` tags from the leading bullets of the release body,
     * e.g. "- [core] Fixed X" or "- [infrastructure_module][zlb] Fixed Y".
     */
    protected function extractModuleCodes(string $body): array
    {
        $codes = [];

        if (preg_match_all('/^-\s*((?:\[\w+\])+)/m', $body, $matches)) {
            foreach ($matches[1] as $tagGroup) {
                preg_match_all('/\[(\w+)\]/', $tagGroup, $tagMatches);
                foreach ($tagMatches[1] as $code) {
                    $codes[$code] = true;
                }
            }
        }

        return array_keys($codes);
    }
}
