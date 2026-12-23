<?php
namespace App\Http\Controllers\Api;
use App\Models\Crop;
class CropController extends CrudController {
    protected string $model = Crop::class;
    protected array $with = ['category'];
    protected array $searchable = ['name','name_en','variety'];
    protected array $filterable = ['crop_category_id','is_active'];
    protected array $rules = ['crop_category_id'=>'required|exists:crop_categories,id','name'=>'required|string|max:255','name_en'=>'nullable|string|max:255','variety'=>'nullable|string|max:255','unit'=>'required|string|max:30','shelf_life_days'=>'nullable|integer|min:0','description'=>'nullable|string','is_active'=>'boolean'];
}
