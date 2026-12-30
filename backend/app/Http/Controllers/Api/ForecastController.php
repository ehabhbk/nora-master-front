<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Forecast;
use App\Services\MultiFactorForecaster;
use Illuminate\Http\Request;

class ForecastController extends Controller
{
    public function __construct(private readonly MultiFactorForecaster $forecaster)
    {
    }

    public function index(Request $request)
    {
        $q = Forecast::with(['crop', 'region', 'market'])->withCount('results')->orderByDesc('id');
        if ($crop = $request->query('crop_id')) $q->where('crop_id', $crop);
        if ($status = $request->query('status')) $q->where('status', $status);
        return response()->json($q->paginate(min((int) $request->query('per_page', 15), 100)));
    }

    public function show(Forecast $forecast)
    {
        return response()->json($forecast->load(['crop', 'region', 'market', 'results' => fn($q) => $q->orderBy('target_date')]));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'crop_id'      => 'required|exists:crops,id',
            'region_id'    => 'nullable|exists:regions,id',
            'market_id'    => 'nullable|exists:markets,id',
            'model_type'   => 'required|in:multifactor_ridge',
            'period_start' => 'required|date',
            'period_end'   => 'required|date|after_or_equal:period_start',
            'horizon_days' => 'nullable|integer|min:7|max:365',
            'notes'        => 'nullable|string',
        ]);
        $data['created_by'] = $request->user()->id;
        $data['status'] = 'pending';
        $forecast = Forecast::create($data);

        return response()->json($this->forecaster->generate($forecast), 201);
    }

    public function run(Request $request, Forecast $forecast)
    {
        return response()->json($this->forecaster->generate($forecast));
    }

    public function destroy(Forecast $forecast)
    {
        $forecast->delete();
        return response()->json(['message' => 'تم الحذف']);
    }
}
