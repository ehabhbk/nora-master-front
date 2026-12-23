<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
class MarketPrice extends Model {
    use HasFactory, SoftDeletes;
    protected $fillable = ['market_id','crop_id','price_date','wholesale_price','retail_price','min_price','max_price','currency','unit','price_trend','change_percent','recorded_by','data_source_id','notes'];
    protected $casts = ['price_date'=>'date','wholesale_price'=>'float','retail_price'=>'float','min_price'=>'float','max_price'=>'float','change_percent'=>'float'];
    public function market(){return $this->belongsTo(Market::class);} public function crop(){return $this->belongsTo(Crop::class);} public function recorder(){return $this->belongsTo(User::class,'recorded_by');}
}
