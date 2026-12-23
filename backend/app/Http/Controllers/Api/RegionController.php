<?php
namespace App\Http\Controllers\Api;
use App\Models\Region;
class RegionController extends CrudController {
    protected string $model = Region::class;
    protected array $with = ['parent'];
    protected array $searchable = ['name','code'];
    protected array $filterable = ['type','parent_id','is_active'];
    protected array $rules = ['name'=>'required|string|max:255','code'=>'nullable|string|max:50','type'=>'required|in:state,locality,zone','parent_id'=>'nullable|exists:regions,id','latitude'=>'nullable|numeric','longitude'=>'nullable|numeric','is_active'=>'boolean'];
}
