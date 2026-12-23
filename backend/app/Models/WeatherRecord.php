<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
class WeatherRecord extends Model { use HasFactory, SoftDeletes; protected $fillable=['region_id','record_date','temperature_avg','temperature_min','temperature_max','rainfall_mm','humidity_percent','condition','source','data_source_id']; protected $casts=['record_date'=>'date','temperature_avg'=>'float','temperature_min'=>'float','temperature_max'=>'float','rainfall_mm'=>'float','humidity_percent'=>'float']; public function region(){return $this->belongsTo(Region::class);} }
