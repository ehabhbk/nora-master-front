<?php
namespace App\Http\Controllers\Api;
use App\Models\ProductionRecord;
use Illuminate\Http\Request;
class ProductionRecordController extends CrudController {
    protected string $model = ProductionRecord::class;
    protected array $with = ['farm','crop','season','creator'];
    protected array $searchable = ['notes'];
    protected array $filterable = ['farm_id','crop_id','season_id','status'];
    protected array $rules = ['farm_id'=>'required|exists:farms,id','crop_id'=>'required|exists:crops,id','season_id'=>'nullable|exists:agricultural_seasons,id','planting_date'=>'nullable|date','harvest_date'=>'nullable|date','planted_area'=>'nullable|numeric|min:0','expected_quantity'=>'nullable|numeric|min:0','actual_quantity'=>'nullable|numeric|min:0','unit'=>'nullable|string|max:30','estimated_cost'=>'nullable|numeric|min:0','quality_grade'=>'nullable|in:A,B,C,D','status'=>'nullable|in:planned,planted,growing,harvested,cancelled','notes'=>'nullable|string','data_source_id'=>'nullable|exists:data_sources,id'];
    protected function afterSave($item, Request $request): void { if(!$item->created_by) $item->update(['created_by'=>$request->user()?->id]); }
}
