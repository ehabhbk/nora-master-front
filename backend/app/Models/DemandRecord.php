<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
class DemandRecord extends Model {
    use HasFactory, SoftDeletes;
    protected $fillable = ['crop_id','market_id','region_id','period_start','period_end','demand_quantity','supplied_quantity','unit','demand_level','source_type','data_source_id','notes'];
    protected $casts = ['period_start'=>'date','period_end'=>'date','demand_quantity'=>'float','supplied_quantity'=>'float'];
    public function crop(){return $this->belongsTo(Crop::class);} public function market(){return $this->belongsTo(Market::class);} public function region(){return $this->belongsTo(Region::class);}
}
