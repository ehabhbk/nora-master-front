<?php
namespace App\Http\Controllers\Api;
use App\Models\Market;
class MarketController extends CrudController {
    protected string $model = Market::class;
    protected array $with = ['region'];
    protected array $searchable = ['name','code','location'];
    protected array $filterable = ['region_id','type','is_active'];
    protected array $rules = ['name'=>'required|string|max:255','code'=>'nullable|string|max:50','region_id'=>'required|exists:regions,id','location'=>'nullable|string|max:255','type'=>'required|in:wholesale,retail,mixed','manager_name'=>'nullable|string|max:255','contact_phone'=>'nullable|string|max:30','is_active'=>'boolean'];
}
