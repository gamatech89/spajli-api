<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PresetOption;
use Illuminate\Http\Request;

class PresetOptionController extends Controller
{
    public function index()
    {
        $presets = PresetOption::all()->groupBy('type');
        return response()->json(['data' => $presets]);
    }

    // Admin Endpoints
    public function store(Request $request)
    {
        $validated = $request->validate([
            'type'        => 'required|in:position,working_hours,benefit',
            'industry_id' => 'nullable|exists:industries,id',
            'name_sr'     => 'required|string|max:255',
            'name_en'     => 'nullable|string|max:255',
        ]);

        $option = PresetOption::create($validated);
        return response()->json(['data' => $option, 'message' => 'Preset option created']);
    }

    public function update(Request $request, PresetOption $presetOption)
    {
        $validated = $request->validate([
            'industry_id' => 'nullable|exists:industries,id',
            'name_sr'     => 'required|string|max:255',
            'name_en'     => 'nullable|string|max:255',
        ]);

        $presetOption->update($validated);
        return response()->json(['data' => $presetOption, 'message' => 'Preset option updated']);
    }

    public function destroy(PresetOption $presetOption)
    {
        $presetOption->delete();
        return response()->json(['message' => 'Preset option deleted']);
    }
}
