<?php
namespace App\Http\Controllers\Api;
use App\Models\WeatherRecord;
class WeatherRecordController extends CrudController {
    protected string $model = WeatherRecord::class;
    protected array $with = ['region'];
    protected array $searchable = ['condition','source'];
    protected array $filterable = ['region_id','record_date'];
    protected array $rules = ['region_id'=>'required|exists:regions,id','record_date'=>'required|date','temperature_avg'=>'nullable|numeric','temperature_min'=>'nullable|numeric','temperature_max'=>'nullable|numeric','rainfall_mm'=>'nullable|numeric|min:0','humidity_percent'=>'nullable|numeric|min:0|max:100','condition'=>'nullable|string|max:100','source'=>'nullable|string|max:255','data_source_id'=>'nullable|exists:data_sources,id'];
}
