<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
class DataSource extends Model { use HasFactory, SoftDeletes; protected $fillable=['name','type','reference','owner','description','last_synced_at','is_active']; protected $casts=['last_synced_at'=>'datetime','is_active'=>'boolean']; }
