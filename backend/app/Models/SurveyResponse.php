<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
class SurveyResponse extends Model { use HasFactory; protected $fillable=['survey_id','question_id','consumer_profile_id','user_id','answer_text','answer_number','answer_json']; protected $casts=['answer_json'=>'array','answer_number'=>'float']; public function survey(){return $this->belongsTo(ConsumerSurvey::class,'survey_id');} public function question(){return $this->belongsTo(SurveyQuestion::class,'question_id');} }
