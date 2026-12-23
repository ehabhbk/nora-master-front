<?php
namespace App\Http\Controllers\Api;
use App\Models\DemandRecord;
use App\Models\ProductionRecord;
use App\Models\SalesRecord;
use App\Models\InventoryRecord;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DemandRecordController extends CrudController {
    protected string $model = DemandRecord::class;
    protected array $with = ['crop','market','region'];
    protected array $searchable = ['notes','source_type'];
    protected array $filterable = ['crop_id','market_id','region_id','demand_level'];
    protected array $rules = ['crop_id'=>'required|exists:crops,id','market_id'=>'nullable|exists:markets,id','region_id'=>'nullable|exists:regions,id','period_start'=>'required|date','period_end'=>'required|date|after_or_equal:period_start','demand_quantity'=>'required|numeric|min:0','supplied_quantity'=>'nullable|numeric|min:0','unit'=>'nullable|string|max:30','demand_level'=>'nullable|in:low,medium,high,critical','source_type'=>'nullable|string|max:50','data_source_id'=>'nullable|exists:data_sources,id','notes'=>'nullable|string'];

    public function analysis(Request $request) {
        $regionId = $request->query('region_id');
        $cropId = $request->query('crop_id');

        $demand = DemandRecord::query()
            ->select('crop_id', DB::raw('SUM(demand_quantity) as demand_qty'), DB::raw('SUM(COALESCE(supplied_quantity,0)) as supplied_qty'))
            ->when($regionId, fn($q)=>$q->where('region_id',$regionId))
            ->when($cropId, fn($q)=>$q->where('crop_id',$cropId))
            ->groupBy('crop_id');

        $production = ProductionRecord::query()
            ->select('crop_id', DB::raw('SUM(COALESCE(actual_quantity, expected_quantity, 0)) as production_qty'))
            ->when($cropId, fn($q)=>$q->where('crop_id',$cropId))
            ->groupBy('crop_id');

        $sales = SalesRecord::query()
            ->select('crop_id', DB::raw('SUM(quantity) as sold_qty'))
            ->when($cropId, fn($q)=>$q->where('crop_id',$cropId))
            ->groupBy('crop_id');

        $inventory = InventoryRecord::query()
            ->select('crop_id', DB::raw('SUM(quantity - COALESCE(reserved_quantity,0)) as stock_qty'))
            ->when($cropId, fn($q)=>$q->where('crop_id',$cropId))
            ->groupBy('crop_id');

        $rows = DB::query()->fromSub($demand,'d')
            ->leftJoinSub($production,'p','p.crop_id','=','d.crop_id')
            ->leftJoinSub($sales,'s','s.crop_id','=','d.crop_id')
            ->leftJoinSub($inventory,'i','i.crop_id','=','d.crop_id')
            ->join('crops','crops.id','=','d.crop_id')
            ->select('d.crop_id','crops.name as crop_name','d.demand_qty','d.supplied_qty',
                DB::raw('COALESCE(p.production_qty,0) as production_qty'),
                DB::raw('COALESCE(s.sold_qty,0) as sold_qty'),
                DB::raw('COALESCE(i.stock_qty,0) as stock_qty'))
            ->get();

        $items = $rows->map(function($r){
            $supply = (float)$r->supplied_qty + (float)$r->stock_qty;
            $demand = (float)$r->demand_qty;
            $gap = $demand - $supply;
            $status = $gap > 0 ? 'shortage' : ($gap < 0 ? 'surplus' : 'balanced');
            return [
                'crop_id'=>$r->crop_id,
                'crop_name'=>$r->crop_name,
                'demand_qty'=>round($demand,2),
                'supplied_qty'=>round((float)$r->supplied_qty,2),
                'production_qty'=>round((float)$r->production_qty,2),
                'sold_qty'=>round((float)$r->sold_qty,2),
                'stock_qty'=>round((float)$r->stock_qty,2),
                'gap'=>round($gap,2),
                'status'=>$status,
            ];
        })->values();

        return response()->json([
            'summary'=>[
                'shortage_count'=>$items->where('status','shortage')->count(),
                'surplus_count'=>$items->where('status','surplus')->count(),
                'balanced_count'=>$items->where('status','balanced')->count(),
            ],
            'items'=>$items,
        ]);
    }
}
