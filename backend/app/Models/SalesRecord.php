<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
class SalesRecord extends Model {
    use HasFactory, SoftDeletes;
    protected $fillable = ['crop_id','market_id','farm_id','seller_id','buyer_id','sale_type','sale_date','quantity','unit','unit_price','total_price','currency','status','notes'];
    protected $casts = ['sale_date'=>'date','quantity'=>'float','unit_price'=>'float','total_price'=>'float'];
    public function crop(){return $this->belongsTo(Crop::class);} public function market(){return $this->belongsTo(Market::class);} public function farm(){return $this->belongsTo(Farm::class);} public function seller(){return $this->belongsTo(User::class,'seller_id');}
}
