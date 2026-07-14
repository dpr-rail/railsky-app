<?php

namespace App\Http\Controllers;

use App\Models\Translation;
use Illuminate\Http\Request;

class InlineTranslationController extends Controller
{
    public function update(Request $request)
    {
        $user = auth()->user();
        abort_unless($user && ($user->hasRole('tenant_admin') || $user->user_type === 'tenant_admin'), 403);

        $data = $request->validate([
            'key' => ['required', 'string', 'starts_with:railsky.'],
            'de' => ['required', 'string'],
            'en' => ['required', 'string'],
        ]);

        $key = $data['key'];

        $existing = Translation::where('key', $key)->where('is_system', true)->first();

        if ($existing) {
            return response()->json([
                'success' => false,
                'message' => __('railsky.inline_translate.errors.system_protected'),
            ], 422);
        }

        $group = explode('.', $key)[0];

        foreach (['de', 'en'] as $locale) {
            Translation::updateOrCreate(
                ['key' => $key, 'locale' => $locale],
                ['value' => $data[$locale], 'group' => $group]
            );
        }

        return response()->json([
            'success' => true,
            'de' => $data['de'],
            'en' => $data['en'],
        ]);
    }
}
