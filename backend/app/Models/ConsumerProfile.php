<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
class ConsumerProfile extends Model { use HasFactory, SoftDeletes; protected $fillable=['user_id','region_id','full_name','phone','gender','age_group','average_monthly_spend','household_size']; protected $casts=['average_monthly_spend'=>'float']; public function user(){return $this->belongsTo(User::class);} public function region(){return $this->belongsTo(Region::class);} public function preferences(){return $this->hasMany(ConsumerPreference::class);} }
