<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
class Recommendation extends Model { use HasFactory, SoftDeletes; protected $fillable=['user_id','crop_id','region_id','market_id','target_role','type','title','message','evidence','priority','status','valid_until']; protected $casts=['evidence'=>'array','valid_until'=>'datetime']; public function crop(){return $this->belongsTo(Crop::class);} public function region(){return $this->belongsTo(Region::class);} }
