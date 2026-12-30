<?php
namespace App\Models;
use App\Support\NorthernState;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Region extends Model
{
    use HasFactory, SoftDeletes;
    protected $fillable = ['name','code','type','parent_id','latitude','longitude','is_active'];
    protected $casts = ['is_active' => 'boolean', 'latitude' => 'float', 'longitude' => 'float'];

    protected static function booted(): void
    {
        static::addGlobalScope('northern_state', function (Builder $query): void {
            $query->whereIn('id', NorthernState::regionIds());
        });
    }
    public function parent() { return $this->belongsTo(Region::class,'parent_id'); }
    public function children() { return $this->hasMany(Region::class,'parent_id'); }
    public function markets() { return $this->hasMany(Market::class); }
    public function farms() { return $this->hasMany(Farm::class); }
}
