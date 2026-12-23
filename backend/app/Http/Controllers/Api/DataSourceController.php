<?php
namespace App\Http\Controllers\Api;
use App\Models\DataSource;
class DataSourceController extends CrudController {
    protected string $model = DataSource::class;
    protected array $with = [];
    protected array $searchable = ['name','reference','owner'];
    protected array $filterable = ['type','is_active'];
    protected array $rules = ['name'=>'required|string|max:255','type'=>'required|in:manual,csv,excel,api,sensor,survey,other','reference'=>'nullable|string|max:255','owner'=>'nullable|string|max:255','description'=>'nullable|string','last_synced_at'=>'nullable|date','is_active'=>'boolean'];
}
