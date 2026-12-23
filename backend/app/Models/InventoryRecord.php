<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
class InventoryRecord extends Model {
    use HasFactory, SoftDeletes;
    protected $fillable = ['farm_id','market_id','crop_id','quantity','reserved_quantity','unit','storage_location','last_updated_date','status','notes','updated_by'];
    protected $casts = ['quantity'=>'float','reserved_quantity'=>'float','last_updated_date'=>'date'];
    public function farm(){return $this->belongsTo(Farm::class);} public function market(){return $this->belongsTo(Market::class);} public function crop(){return $this->belongsTo(Crop::class);}
}
