<?php
namespace App\Http\Controllers\Api;
use App\Models\Farmer;
use Illuminate\Http\Request;
class FarmerController extends CrudController {
    protected string $model = Farmer::class;
    protected array $with = ['user','region','farms'];
    protected array $searchable = ['full_name','phone','national_id'];
    protected array $filterable = ['region_id','status','user_id'];
    protected array $rules = ['user_id'=>'nullable|exists:users,id','region_id'=>'nullable|exists:regions,id','national_id'=>'nullable|string|max:50','full_name'=>'required|string|max:255','phone'=>'nullable|string|max:30','gender'=>'nullable|string|max:20','birth_date'=>'nullable|date','address'=>'nullable|string|max:255','experience_years'=>'nullable|numeric|min:0','status'=>'nullable|in:active,inactive'];
}
