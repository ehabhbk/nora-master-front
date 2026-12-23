<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
class ForecastResult extends Model { use HasFactory; protected $fillable=['forecast_id','target_date','predicted_demand','predicted_price','lower_bound','upper_bound','confidence_percent','actual_demand','unit','notes']; protected $casts=['target_date'=>'date','predicted_demand'=>'float','predicted_price'=>'float','lower_bound'=>'float','upper_bound'=>'float','confidence_percent'=>'float','actual_demand'=>'float']; public function forecast(){return $this->belongsTo(Forecast::class);} }
