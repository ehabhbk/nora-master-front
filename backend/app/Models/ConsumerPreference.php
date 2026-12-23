<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
class ConsumerPreference extends Model { use HasFactory; protected $fillable=['consumer_profile_id','crop_id','preference_score','preferred_quantity','unit','preferred_price_range','purchase_frequency','seasonality','reason']; protected $casts=['preferred_quantity'=>'float']; public function profile(){return $this->belongsTo(ConsumerProfile::class,'consumer_profile_id');} public function crop(){return $this->belongsTo(Crop::class);} }
