<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
class ConsumerSurvey extends Model { use HasFactory, SoftDeletes; protected $fillable=['title','description','target_region_id','start_date','end_date','status','created_by']; protected $casts=['start_date'=>'date','end_date'=>'date']; public function questions(){return $this->hasMany(SurveyQuestion::class,'survey_id');} public function responses(){return $this->hasMany(SurveyResponse::class,'survey_id');} public function region(){return $this->belongsTo(Region::class,'target_region_id');} }
