<?php
namespace App\Models;
use App\Support\NorthernState;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Market extends Model
{
    use HasFactory, SoftDeletes;
    protected $fillable = ['name','code','region_id','location','type','manager_name','contact_phone','is_active'];
    protected $casts = ['is_active'=>'boolean'];

    protected static function booted(): void
    {
        static::addGlobalScope('northern_state', function (Builder $query): void {
            $query->whereIn('region_id', NorthernState::regionIds());
        });
    }
    public function region() { return $this->belongsTo(Region::class); }
    public function prices() { return $this->hasMany(MarketPrice::class); }
    public function sales() { return $this->hasMany(SalesRecord::class); }
}
