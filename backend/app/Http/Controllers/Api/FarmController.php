<?php
namespace App\Http\Controllers\Api;
use App\Models\Farm;
class FarmController extends CrudController {
    protected string $model = Farm::class;
    protected array $with = ['farmer','region'];
    protected array $searchable = ['name','location'];
    protected array $filterable = ['farmer_id','region_id','status'];
    protected array $rules = ['farmer_id'=>'required|exists:farmers,id','region_id'=>'nullable|exists:regions,id','name'=>'required|string|max:255','location'=>'nullable|string|max:255','total_area'=>'nullable|numeric|min:0','cultivated_area'=>'nullable|numeric|min:0','soil_type'=>'nullable|string|max:100','irrigation_type'=>'nullable|string|max:100','latitude'=>'nullable|numeric','longitude'=>'nullable|numeric','status'=>'nullable|in:active,inactive'];
}
