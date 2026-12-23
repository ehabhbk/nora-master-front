<?php
namespace App\Http\Controllers\Api;
use App\Models\MarketPrice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MarketPriceController extends CrudController {
    protected string $model = MarketPrice::class;
    protected array $with = ['market','crop','recorder'];
    protected array $searchable = ['notes'];
    protected array $filterable = ['market_id','crop_id','price_date'];
    protected array $rules = ['market_id'=>'required|exists:markets,id','crop_id'=>'required|exists:crops,id','price_date'=>'required|date','wholesale_price'=>'nullable|numeric|min:0','retail_price'=>'nullable|numeric|min:0','min_price'=>'nullable|numeric|min:0','max_price'=>'nullable|numeric|min:0','currency'=>'nullable|string|max:10','unit'=>'nullable|string|max:30','price_trend'=>'nullable|in:up,down,stable','change_percent'=>'nullable|numeric','notes'=>'nullable|string','data_source_id'=>'nullable|exists:data_sources,id'];
    protected function afterSave($item, Request $request): void { if(!$item->recorded_by) $item->update(['recorded_by'=>$request->user()?->id]); }

    public function compare(Request $request) {
        $cropId = $request->query('crop_id');
        $days = (int) $request->query('days', 30);
        $from = now()->subDays($days)->toDateString();
        $q = MarketPrice::query()->with(['market','crop'])
            ->where('price_date','>=',$from);
        if ($cropId) $q->where('crop_id',$cropId);
        $rows = $q->orderBy('price_date')->get();

        $byMarket = $rows->groupBy('market_id')->map(function($items){
            $latest = $items->sortByDesc('price_date')->first();
            $prev = $items->sortByDesc('price_date')->skip(1)->first();
            $avg = $items->avg(fn($i)=>$i->retail_price ?? $i->wholesale_price ?? 0);
            $latestPrice = $latest->retail_price ?? $latest->wholesale_price ?? 0;
            $prevPrice = $prev ? ($prev->retail_price ?? $prev->wholesale_price ?? 0) : null;
            $change = $prevPrice ? round((($latestPrice-$prevPrice)/max($prevPrice,0.01))*100,2) : null;
            return [
                'market_id'=>$latest->market_id,
                'market_name'=>$latest->market?->name,
                'crop_name'=>$latest->crop?->name,
                'latest_price'=>$latestPrice,
                'previous_price'=>$prevPrice,
                'change_percent'=>$change,
                'average_price'=>round($avg,2),
                'min_price'=>round($items->min(fn($i)=>$i->min_price ?? $i->retail_price ?? $i->wholesale_price ?? 0),2),
                'max_price'=>round($items->max(fn($i)=>$i->max_price ?? $i->retail_price ?? $i->wholesale_price ?? 0),2),
                'latest_date'=>$latest->price_date?->toDateString(),
            ];
        })->values();

        $bestMarket = $byMarket->sortBy('latest_price')->first();
        $highestMarket = $byMarket->sortByDesc('latest_price')->first();

        return response()->json([
            'summary'=>[
                'best_market'=>$bestMarket,
                'highest_market'=>$highestMarket,
                'markets_count'=>$byMarket->count(),
            ],
            'markets'=>$byMarket,
            'series'=>$rows->map(fn($r)=>[
                'date'=>$r->price_date?->toDateString(),
                'market'=>$r->market?->name,
                'crop'=>$r->crop?->name,
                'retail_price'=>$r->retail_price,
                'wholesale_price'=>$r->wholesale_price,
            ])->values(),
        ]);
    }
}
