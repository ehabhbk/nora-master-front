<?php
namespace App\Http\Controllers\Api;
use App\Models\InventoryRecord;
class InventoryRecordController extends CrudController {
    protected string $model = InventoryRecord::class;
    protected array $with = ['farm','market','crop'];
    protected array $searchable = ['storage_location','notes'];
    protected array $filterable = ['farm_id','market_id','crop_id','status'];
    protected array $rules = ['farm_id'=>'nullable|exists:farms,id','market_id'=>'nullable|exists:markets,id','crop_id'=>'required|exists:crops,id','quantity'=>'required|numeric|min:0','reserved_quantity'=>'nullable|numeric|min:0','unit'=>'nullable|string|max:30','storage_location'=>'nullable|string|max:255','last_updated_date'=>'nullable|date','status'=>'nullable|in:available,low,out_of_stock,damaged','notes'=>'nullable|string'];
}
