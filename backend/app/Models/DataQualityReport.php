<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
class DataQualityReport extends Model { use HasFactory; protected $fillable=['data_source_id','entity_type','total_records','complete_records','missing_values','duplicate_records','completeness_percent','issues','status','generated_by','generated_at']; protected $casts=['issues'=>'array','generated_at'=>'datetime','completeness_percent'=>'float']; public function dataSource(){return $this->belongsTo(DataSource::class);} }
