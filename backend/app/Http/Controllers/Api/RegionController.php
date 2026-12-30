<?php
namespace App\Http\Controllers\Api;

use App\Support\NorthernState;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RegionController extends CrudController
{
    protected string $model = \App\Models\Region::class;
    protected array $with = ['parent'];
    protected array $searchable = ['name', 'code'];
    protected array $filterable = ['type', 'parent_id', 'is_active'];
    protected array $rules = [
        'name' => 'required|string|max:255',
        'code' => 'nullable|string|max:50',
        'type' => 'required|in:state,locality,zone',
        'parent_id' => 'nullable|exists:regions,id',
        'latitude' => 'nullable|numeric',
        'longitude' => 'nullable|numeric',
        'is_active' => 'boolean',
    ];

    public function store(Request $request)
    {
        $allowed = NorthernState::regionIds();
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'code' => ['nullable', 'string', 'max:50', Rule::unique('regions', 'code')],
            'type' => ['required', Rule::in(['locality', 'zone'])],
            'parent_id' => ['required', Rule::in($allowed)],
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            'is_active' => 'boolean',
        ], [
            'type.in' => 'النظام مقصور على الولاية الشمالية؛ يمكن إضافة محلية أو منطقة تابعة لها فقط.',
            'parent_id.in' => 'يجب أن تتبع المنطقة الولاية الشمالية أو إحدى محلياتها.',
        ]);

        $item = \App\Models\Region::create($data);
        return response()->json($item->load($this->with), 201);
    }

    public function update(Request $request, $id)
    {
        $item = \App\Models\Region::findOrFail($id);
        if ($item->code === NorthernState::STATE_CODE) {
            return response()->json([
                'message' => 'لا يمكن تعديل الولاية الشمالية (النطاق الأساسي للنظام).',
            ], 422);
        }

        $allowed = NorthernState::regionIds();
        $data = $request->validate([
            'name' => 'sometimes|string|max:255',
            'code' => ['nullable', 'string', 'max:50', Rule::unique('regions', 'code')->ignore($item->id)],
            'type' => ['sometimes', Rule::in(['locality', 'zone'])],
            'parent_id' => ['sometimes', Rule::in($allowed)],
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            'is_active' => 'boolean',
        ], [
            'type.in' => 'النظام مقصور على الولاية الشمالية؛ لا يمكن إنشاء ولاية أخرى.',
            'parent_id.in' => 'يجب أن تتبع المنطقة الولاية الشمالية أو إحدى محلياتها.',
        ]);

        $item->update($data);
        return response()->json($item->load($this->with));
    }

    public function destroy($id)
    {
        $item = \App\Models\Region::findOrFail($id);
        if ($item->code === NorthernState::STATE_CODE) {
            return response()->json([
                'message' => 'لا يمكن حذف الولاية الشمالية (النطاق الأساسي للنظام).',
            ], 422);
        }
        $item->delete();
        return response()->json(['message' => 'تم الحذف بنجاح']);
    }
}
