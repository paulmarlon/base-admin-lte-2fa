<?php

namespace App\Http\Controllers;

use App\Models\InstitutionSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class InstitutionSettingController extends Controller
{
    public function edit(): View
    {
        $setting = InstitutionSetting::query()->orderBy('id')->firstOrFail();

        return view('institution.edit', [
            'setting' => $setting,
            'legalTypes' => InstitutionSetting::LEGAL_IDENTIFIER_TYPES,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'legal_identifier' => ['nullable', 'string', 'max:80'],
            'legal_identifier_type' => [
                'nullable',
                'string',
                Rule::in(array_keys(InstitutionSetting::LEGAL_IDENTIFIER_TYPES)),
            ],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:190'],
            'website' => ['nullable', 'url', 'max:255'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp,svg', 'max:2048'],
            'remove_logo' => ['nullable', 'boolean'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $setting = InstitutionSetting::query()->orderBy('id')->firstOrFail();

        if (blank($validated['legal_identifier'] ?? null)) {
            $validated['legal_identifier'] = null;
            $validated['legal_identifier_type'] = null;
        }

        if ($request->boolean('remove_logo') && $setting->logo) {
            Storage::disk('public')->delete($setting->logo);
            $validated['logo'] = null;
        }

        if ($request->hasFile('logo')) {
            if ($setting->logo) {
                Storage::disk('public')->delete($setting->logo);
            }

            $validated['logo'] = $request->file('logo')->store('institution', 'public');
        } else {
            unset($validated['logo']);
        }

        unset($validated['remove_logo']);

        $setting->update($validated);

        Cache::forget(InstitutionSetting::CACHE_KEY);

        return redirect()
            ->route('institution.edit')
            ->with('status', 'Configuración institucional actualizada.');
    }
}
