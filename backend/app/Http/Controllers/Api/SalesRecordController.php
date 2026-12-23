<?php
namespace App\Http\Controllers\Api;
use App\Models\SalesRecord;
use Illuminate\Http\Request;
class SalesRecordController extends CrudController {
    protected string $model = SalesRecord::class;
    protected array $with = ['crop','market','farm','seller'];
    protected array $searchable = ['notes'];
    protected array $filterable = ['crop_id','market_id','farm_id','seller_id','sale_type','status'];
    protected array $rules = ['crop_id'=>'required|exists:crops,id','market_id'=>'nullable|exists:markets,id','farm_id'=>'nullable|exists:farms,id','seller_id'=>'nullable|exists:users,id','buyer_id'=>'nullable|exists:users,id','sale_type'=>'required|in:wholesale,retail,direct','sale_date'=>'required|date','quantity'=>'required|numeric|min:0','unit'=>'nullable|string|max:30','unit_price'=>'required|numeric|min:0','total_price'=>'required|numeric|min:0','currency'=>'nullable|string|max:10','status'=>'nullable|in:pending,completed,cancelled','notes'=>'nullable|string'];
    protected function afterSave($item, Request $request): void { if(!$item->seller_id) $item->update(['seller_id'=>$request->user()?->id]); }
}
