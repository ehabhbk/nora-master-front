<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AgriculturalSeason extends Model
{
    use HasFactory, SoftDeletes;
    protected $fillable = ['name','year_label','start_date','end_date','notes','is_active'];
    protected $casts = ['start_date'=>'date','end_date'=>'date','is_active'=>'boolean'];
}
