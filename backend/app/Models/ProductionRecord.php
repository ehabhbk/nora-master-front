<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
class ProductionRecord extends Model {
    use HasFactory, SoftDeletes;
    protected $fillable = ['farm_id','crop_id','season_id','planting_date','harvest_date','planted_area','expected_quantity','actual_quantity','unit','estimated_cost','quality_grade','status','notes','created_by','data_source_id'];
    protected $casts = ['planting_date'=>'date','harvest_date'=>'date','planted_area'=>'float','expected_quantity'=>'float','actual_quantity'=>'float','estimated_cost'=>'float'];
    public function farm(){return $this->belongsTo(Farm::class);} public function crop(){return $this->belongsTo(Crop::class);} public function season(){return $this->belongsTo(AgriculturalSeason::class,'season_id');} public function creator(){return $this->belongsTo(User::class,'created_by');}
}
