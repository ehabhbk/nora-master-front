<?php
namespace App\Http\Controllers\Api;
use App\Models\ConsumerProfile;
class ConsumerProfileController extends CrudController {
    protected string $model = ConsumerProfile::class;
    protected array $with = ['user','region','preferences.crop'];
    protected array $searchable = ['full_name','phone'];
    protected array $filterable = ['region_id','user_id'];
    protected array $rules = ['user_id'=>'nullable|exists:users,id','region_id'=>'nullable|exists:regions,id','full_name'=>'required|string|max:255','phone'=>'nullable|string|max:30','gender'=>'nullable|string|max:20','age_group'=>'nullable|string|max:50','average_monthly_spend'=>'nullable|numeric|min:0','household_size'=>'nullable|string|max:50'];
}
