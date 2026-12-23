<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Farm extends Model
{
    use HasFactory, SoftDeletes;
    protected $fillable = ['farmer_id','region_id','name','location','total_area','cultivated_area','soil_type','irrigation_type','latitude','longitude','status'];
    protected $casts = ['total_area'=>'float','cultivated_area'=>'float','latitude'=>'float','longitude'=>'float'];
    public function farmer() { return $this->belongsTo(Farmer::class); }
    public function region() { return $this->belongsTo(Region::class); }
    public function productionRecords() { return $this->hasMany(ProductionRecord::class); }
    public function inventoryRecords() { return $this->hasMany(InventoryRecord::class); }
}
