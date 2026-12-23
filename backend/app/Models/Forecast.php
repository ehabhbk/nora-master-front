<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
class Forecast extends Model { use HasFactory, SoftDeletes; protected $fillable=['crop_id','region_id','market_id','model_type','period_start','period_end','horizon_days','input_summary','parameters','status','notes','created_by']; protected $casts=['period_start'=>'date','period_end'=>'date','input_summary'=>'array','parameters'=>'array']; public function crop(){return $this->belongsTo(Crop::class);} public function region(){return $this->belongsTo(Region::class);} public function market(){return $this->belongsTo(Market::class);} public function results(){return $this->hasMany(ForecastResult::class);} }
