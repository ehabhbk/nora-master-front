<?php
namespace App\Http\Controllers\Api;

use App\Support\NorthernState;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MarketController extends CrudController
{
    protected string $model = \App\Models\Market::class;
    protected array $with = ['region'];
    protected array $searchable = ['name', 'code', 'location'];
    protected array $filterable = ['region_id', 'type', 'is_active'];
    protected array $rules = [
        'name' => 'required|string|max:255',
        'code' => 'nullable|string|max:50',
        'region_id' => 'required|exists:regions,id',
        'location' => 'nullable|string|max:255',
        'type' => 'required|in:wholesale,retail,mixed',
        'manager_name' => 'nullable|string|max:255',
        'contact_phone' => 'nullable|string|max:30',
        'is_active' => 'boolean',
    ];

    public function store(Request $request)
    {
        $data = $request->validate($this->rules + [
            'region_id' => ['required', Rule::in(NorthernState::regionIds())],
        ], ['region_id.in' => 'يمكن إنشاء أسواق داخل محليات الولاية الشمالية فقط.']);

        $item = \App\Models\Market::create($data);
        return response()->json($item->load($this->with), 201);
    }

    public function update(Request $request, $id)
    {
        $item = \App\Models\Market::findOrFail($id);
        $rules = $this->rules;
        $rules['name'] = 'sometimes|string|max:255';
        $rules['type'] = 'sometimes|in:wholesale,retail,mixed';
        $data = $request->validate($rules);

        $targetRegion = $data['region_id'] ?? $item->region_id;
        if (!NorthernState::isRegionAllowed($targetRegion)) {
            return response()->json(['message' => 'يمكن نقل السوق داخل محليات الولاية الشمالية فقط.'], 422);
        }
        $item->update($data);
        return response()->json($item->load($this->with));
    }
}
