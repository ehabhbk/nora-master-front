<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Crop;
use App\Models\DemandRecord;
use App\Models\Farm;
use App\Models\Farmer;
use App\Models\Market;
use App\Models\MarketPrice;
use App\Models\ProductionRecord;
use App\Models\Recommendation;
use App\Models\SalesRecord;
use App\Models\DataQualityReport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $totalFarmers = Farmer::count();
        $totalFarms = Farm::count();
        $totalCrops = Crop::count();
        $totalProduction = (float) ProductionRecord::sum(DB::raw('COALESCE(actual_quantity, expected_quantity, 0)'));
        $totalMarkets = Market::count();
        $avgPrice = round((float) MarketPrice::whereNotNull('retail_price')->avg('retail_price'), 2);

        // most/least demanded crops (by demand_records quantity sum)
        $demandByCrop = DemandRecord::select('crop_id', DB::raw('SUM(demand_quantity) as total_demand'))
            ->groupBy('crop_id')->with('crop:id,name')->get();
        $mostDemanded = $demandByCrop->sortByDesc('total_demand')->take(5)->values()->map(fn($r)=>[
            'crop'=>$r->crop?->name,'value'=>round((float)$r->total_demand,2)
        ]);
        $leastDemanded = $demandByCrop->sortBy('total_demand')->take(5)->values()->map(fn($r)=>[
            'crop'=>$r->crop?->name,'value'=>round((float)$r->total_demand,2)
        ]);

        // supply vs demand totals
        $totalDemand = (float) DemandRecord::sum('demand_quantity');
        $totalSupply = (float) DemandRecord::sum(DB::raw('COALESCE(supplied_quantity,0)')) + (float) \App\Models\InventoryRecord::sum('quantity');
        $supplyDemandGap = round($totalDemand - $totalSupply, 2);

        // price change rate (last 30 days vs previous 30)
        $now = now();
        $last30 = MarketPrice::where('price_date','>=',$now->copy()->subDays(30))->avg(DB::raw('COALESCE(retail_price,wholesale_price)'));
        $prev30 = MarketPrice::whereBetween('price_date',[$now->copy()->subDays(60), $now->copy()->subDays(30)])->avg(DB::raw('COALESCE(retail_price,wholesale_price)'));
        $priceChangeRate = ($prev30 && $prev30 > 0) ? round((($last30 - $prev30) / $prev30) * 100, 2) : null;

        // data quality
        $latestQuality = DataQualityReport::orderByDesc('generated_at')->take(10)->get();
        $avgCompleteness = round((float) ($latestQuality->avg('completeness_percent') ?? 0), 2);
        $missingDataAlerts = (int) ($latestQuality->sum('missing_values') ?? 0);

        // charts
        $priceTrend = MarketPrice::select(
                DB::raw("DATE_FORMAT(price_date, '%Y-%m') as month"),
                DB::raw('AVG(COALESCE(retail_price,wholesale_price)) as avg_price')
            )
            ->where('price_date','>=',$now->copy()->subMonths(11)->startOfMonth())
            ->groupBy('month')->orderBy('month')->get();

        $productionByCrop = ProductionRecord::select('crop_id', DB::raw('SUM(COALESCE(actual_quantity,expected_quantity,0)) as qty'))
            ->groupBy('crop_id')->with('crop:id,name')->orderByDesc('qty')->limit(8)->get()
            ->map(fn($r)=>['name'=>$r->crop?->name,'value'=>round((float)$r->qty,2)]);

        $supplyDemandByCrop = DemandRecord::select('crop_id', DB::raw('SUM(demand_quantity) as demand_qty'), DB::raw('SUM(COALESCE(supplied_quantity,0)) as supply_qty'))
            ->groupBy('crop_id')->with('crop:id,name')->limit(8)->get()
            ->map(fn($r)=>['name'=>$r->crop?->name,'demand'=>round((float)$r->demand_qty,2),'supply'=>round((float)$r->supply_qty,2)]);

        $marketComparison = MarketPrice::select('market_id', DB::raw('AVG(COALESCE(retail_price,wholesale_price)) as avg_price'))
            ->groupBy('market_id')->with('market:id,name')->orderByDesc('avg_price')->limit(8)->get()
            ->map(fn($r)=>['name'=>$r->market?->name,'avg_price'=>round((float)$r->avg_price,2)]);

        $seasonalDemand = DemandRecord::select(DB::raw("DATE_FORMAT(period_start, '%Y-%m') as month"), DB::raw('SUM(demand_quantity) as demand_qty'))
            ->where('period_start','>=',$now->copy()->subMonths(11)->startOfMonth())
            ->groupBy('month')->orderBy('month')->get();

        $recentRecommendations = Recommendation::with('crop:id,name')
            ->when(!$user->hasRole('admin'), fn($q)=>$q->where(function($w) use ($user){
                $w->whereNull('target_role')->orWhereIn('target_role',$user->roleSlugs())->orWhere('user_id',$user->id);
            }))
            ->orderByDesc('id')->limit(5)->get();

        $recentAlerts = \App\Models\Notification::where('user_id',$user->id)->orderByDesc('id')->limit(5)->get();

        return response()->json([
            'kpis' => [
                'farmers' => $totalFarmers,
                'farms' => $totalFarms,
                'crops' => $totalCrops,
                'total_production' => round($totalProduction,2),
                'markets' => $totalMarkets,
                'avg_price' => $avgPrice,
                'most_demanded' => $mostDemanded,
                'least_demanded' => $leastDemanded,
                'demand_total' => round($totalDemand,2),
                'supply_total' => round($totalSupply,2),
                'supply_demand_gap' => $supplyDemandGap,
                'price_change_rate' => $priceChangeRate,
                'data_completeness' => $avgCompleteness,
                'missing_data_alerts' => $missingDataAlerts,
            ],
            'charts' => [
                'price_trend' => $priceTrend,
                'production_by_crop' => $productionByCrop,
                'supply_demand' => $supplyDemandByCrop,
                'market_comparison' => $marketComparison,
                'seasonal_demand' => $seasonalDemand,
            ],
            'recent_recommendations' => $recentRecommendations,
            'recent_notifications' => $recentAlerts,
        ]);
    }
}
