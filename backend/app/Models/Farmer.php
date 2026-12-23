<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Farmer extends Model
{
    use HasFactory, SoftDeletes;
    protected $fillable = ['user_id','region_id','national_id','full_name','phone','gender','birth_date','address','experience_years','status'];
    protected $casts = ['birth_date'=>'date','experience_years'=>'float'];
    public function user() { return $this->belongsTo(User::class); }
    public function region() { return $this->belongsTo(Region::class); }
    public function farms() { return $this->hasMany(Farm::class); }
}
