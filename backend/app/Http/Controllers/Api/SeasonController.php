<?php
namespace App\Http\Controllers\Api;
use App\Models\AgriculturalSeason;
class SeasonController extends CrudController {
    protected string $model = AgriculturalSeason::class;
    protected array $with = [];
    protected array $searchable = ['name','year_label'];
    protected array $filterable = ['is_active'];
    protected array $rules = ['name'=>'required|string|max:255','year_label'=>'nullable|string|max:20','start_date'=>'required|date','end_date'=>'required|date|after_or_equal:start_date','notes'=>'nullable|string','is_active'=>'boolean'];
}
