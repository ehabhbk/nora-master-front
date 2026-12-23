<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Crop;
use App\Models\DemandRecord;
use App\Models\Market;
use App\Models\MarketPrice;
use App\Models\ProductionRecord;
use App\Models\SalesRecord;
use App\Models\InventoryRecord;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function production(Request $request)
    {
        $q = ProductionRecord::with(['crop.category','farm.region','season'])
            ->when($request->query('from'), fn($qq,$v)=>$qq->whereDate('harvest_date','>=',$v))
            ->when($request->query('to'), fn($qq,$v)=>$qq->whereDate('harvest_date','<=',$v))
            ->when($request->query('crop_id'), fn($qq,$v)=>$qq->where('crop_id',$v))
            ->when($request->query('region_id'), fn($qq,$v)=>$qq->whereHas('farm', fn($f)=>$f->where('region_id',$v)));
        $rows = $q->orderByDesc('harvest_date')->limit(500)->get();
        $summary = [
            'total_records'=>$rows->count(),
            'total_expected'=>round((float)$rows->sum('expected_quantity'),2),
            'total_actual'=>round((float)$rows->sum('actual_quantity'),2),
            'total_area'=>round((float)$rows->sum('planted_area'),2),
        ];
        $byCrop = $rows->groupBy('crop_id')->map(fn($g)=>[
            'crop'=>$g->first()->crop?->name,
            'expected'=>round((float)$g->sum('expected_quantity'),2),
            'actual'=>round((float)$g->sum('actual_quantity'),2),
        ])->values();
        return response()->json(['summary'=>$summary,'by_crop'=>$byCrop,'rows'=>$rows]);
    }

    public function prices(Request $request)
    {
        $q = MarketPrice::with(['crop','market.region'])
            ->when($request->query('from'), fn($qq,$v)=>$qq->whereDate('price_date','>=',$v))
            ->when($request->query('to'), fn($qq,$v)=>$qq->whereDate('price_date','<=',$v))
            ->when($request->query('crop_id'), fn($qq,$v)=>$qq->where('crop_id',$v))
            ->when($request->query('market_id'), fn($qq,$v)=>$qq->where('market_id',$v));
        $rows = $q->orderByDesc('price_date')->limit(500)->get();
        $avg = round((float)$rows->avg(fn($r)=>$r->retail_price ?? $r->wholesale_price ?? 0),2);
        $byCrop = $rows->groupBy('crop_id')->map(fn($g)=>[
            'crop'=>$g->first()->crop?->name,
            'avg_price'=>round((float)$g->avg(fn($r)=>$r->retail_price ?? $r->wholesale_price ?? 0),2),
            'min_price'=>round((float)$g->min(fn($r)=>$r->min_price ?? $r->retail_price ?? $r->wholesale_price ?? 0),2),
            'max_price'=>round((float)$g->max(fn($r)=>$r->max_price ?? $r->retail_price ?? $r->wholesale_price ?? 0),2),
        ])->values();
        return response()->json(['summary'=>['count'=>$rows->count(),'avg_price'=>$avg],'by_crop'=>$byCrop,'rows'=>$rows]);
    }

    public function supplyDemand(Request $request)
    {
        $rows = DemandRecord::with(['crop','region','market'])
            ->when($request->query('crop_id'), fn($q,$v)=>$q->where('crop_id',$v))
            ->when($request->query('region_id'), fn($q,$v)=>$q->where('region_id',$v))
            ->orderByDesc('period_start')->limit(500)->get();
        $grouped = $rows->groupBy('crop_id')->map(function($g){
            $d = (float)$g->sum('demand_quantity'); $s = (float)$g->sum('supplied_quantity');
            return ['crop'=>$g->first()->crop?->name,'demand'=>round($d,2),'supply'=>round($s,2),'gap'=>round($d-$s,2)];
        })->values();
        return response()->json(['summary'=>['total_demand'=>round((float)$rows->sum('demand_quantity'),2),'total_supply'=>round((float)$rows->sum('supplied_quantity'),2)],'by_crop'=>$grouped,'rows'=>$rows]);
    }

    public function forecast(Request $request)
    {
        $q = \App\Models\Forecast::with(['crop','region','market','results'])
            ->when($request->query('crop_id'), fn($qq,$v)=>$qq->where('crop_id',$v))
            ->orderByDesc('id')->limit(100);
        $rows = $q->get();
        return response()->json(['summary'=>['count'=>$rows->count(),'completed'=>$rows->where('status','completed')->count(),'insufficient'=>$rows->where('status','insufficient_data')->count()],'rows'=>$rows]);
    }

    public function consumers(Request $request)
    {
        $prefs = \App\Models\ConsumerPreference::with(['crop','profile.region'])->get();
        $topCrops = $prefs->groupBy('crop_id')->map(fn($g)=>[
            'crop'=>$g->first()->crop?->name,
            'preferences_count'=>$g->count(),
            'avg_score'=>round((float)$g->avg('preference_score'),2),
            'total_preferred_qty'=>round((float)$g->sum('preferred_quantity'),2),
        ])->sortByDesc('preferences_count')->values();
        $surveys = \App\Models\ConsumerSurvey::withCount('responses')->orderByDesc('id')->limit(20)->get();
        return response()->json(['top_crops'=>$topCrops,'surveys'=>$surveys,'summary'=>['preferences'=>$prefs->count(),'surveys'=>$surveys->count()]]);
    }

    public function dataQuality(Request $request)
    {
        $reports = \App\Models\DataQualityReport::with('dataSource')->orderByDesc('generated_at')->limit(200)->get();
        $summary = [
            'count'=>$reports->count(),
            'avg_completeness'=>round((float)$reports->avg('completeness_percent'),2),
            'missing_values'=>(int)$reports->sum('missing_values'),
            'duplicates'=>(int)$reports->sum('duplicate_records'),
        ];
        return response()->json(['summary'=>$summary,'rows'=>$reports]);
    }

    public function markets(Request $request)
    {
        $rows = Market::with('region')->withCount(['prices','sales'])->get();
        $perf = $rows->map(function($m){
            $avg = MarketPrice::where('market_id',$m->id)->avg(DB::raw('COALESCE(retail_price,wholesale_price)'));
            $sales = SalesRecord::where('market_id',$m->id)->sum('total_price');
            return ['market'=>$m->name,'region'=>$m->region?->name,'prices_count'=>$m->prices_count,'sales_count'=>$m->sales_count,'avg_price'=>round((float)$avg,2),'sales_total'=>round((float)$sales,2)];
        });
        return response()->json(['rows'=>$perf]);
    }

    public function regionsComparison(Request $request)
    {
        $regions = \App\Models\Region::where('type','state')->orWhere('type','locality')->get();
        $rows = $regions->map(function($r){
            $production = ProductionRecord::whereHas('farm', fn($q)=>$q->where('region_id',$r->id))->sum(DB::raw('COALESCE(actual_quantity,expected_quantity,0)'));
            $demand = DemandRecord::where('region_id',$r->id)->sum('demand_quantity');
            return ['region'=>$r->name,'type'=>$r->type,'production'=>round((float)$production,2),'demand'=>round((float)$demand,2),'gap'=>round((float)$demand-(float)$production,2)];
        })->filter(fn($r)=>$r['production']>0 || $r['demand']>0)->values();
        return response()->json(['rows'=>$rows]);
    }
}
