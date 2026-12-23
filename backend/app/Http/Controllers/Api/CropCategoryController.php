<?php
namespace App\Http\Controllers\Api;
use App\Models\CropCategory;
class CropCategoryController extends CrudController {
    protected string $model = CropCategory::class;
    protected array $with = [];
    protected array $searchable = ['name','slug'];
    protected array $filterable = [];
    protected array $rules = ['name'=>'required|string|max:255','slug'=>'required|string|max:255','description'=>'nullable|string'];
}
