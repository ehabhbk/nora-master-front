<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Crop extends Model
{
    use HasFactory, SoftDeletes;
    protected $fillable = ['crop_category_id','name','name_en','variety','unit','shelf_life_days','description','is_active'];
    protected $casts = ['is_active'=>'boolean'];
    public function category() { return $this->belongsTo(CropCategory::class,'crop_category_id'); }
    public function productionRecords() { return $this->hasMany(ProductionRecord::class); }
    public function marketPrices() { return $this->hasMany(MarketPrice::class); }
    public function salesRecords() { return $this->hasMany(SalesRecord::class); }
    public function demandRecords() { return $this->hasMany(DemandRecord::class); }
}
