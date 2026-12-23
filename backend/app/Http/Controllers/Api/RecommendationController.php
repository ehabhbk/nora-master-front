<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Crop;
use App\Models\DemandRecord;
use App\Models\InventoryRecord;
use App\Models\MarketPrice;
use App\Models\ProductionRecord;
use App\Models\Recommendation;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RecommendationController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $q = Recommendation::with(['crop','region','market'])->orderByDesc('id');
        if (!$user->hasRole('admin')) {
            $q->where(function($w) use ($user){
                $w->whereNull('target_role')->orWhereIn('target_role',$user->roleSlugs())->orWhere('user_id',$user->id);
            });
        }
        if ($status = $request->query('status')) $q->where('status',$status);
        if ($type = $request->query('type')) $q->where('type',$type);
        return response()->json($q->paginate(min((int)$request->query('per_page',15),100)));
    }

    public function generate(Request $request)
    {
        $user = $request->user();
        $created = [];

        // 1) High demand crops
        $demand = DemandRecord::select('crop_id', DB::raw('SUM(demand_quantity) as demand_qty'), DB::raw('SUM(COALESCE(supplied_quantity,0)) as supply_qty'))
            ->groupBy('crop_id')->with('crop:id,name')->get();
        foreach ($demand as $row) {
            $gap = (float)$row->demand_qty - (float)$row->supply_qty;
            $cropName = $row->crop?->name ?? 'محصول';
            if ($gap > 0) {
                $created[] = Recommendation::create([
                    'crop_id'=>$row->crop_id,
                    'target_role'=>'farmer',
                    'type'=>'crop',
                    'title'=>"فرصة زراعة: {$cropName}",
                    'message'=>"الطلب على {$cropName} أعلى من المعروض بفارق ".round($gap,2)." وحدة. يوصى بزيادة الإنتاج أو تحسين التوريد.",
                    'evidence'=>['demand'=>$row->demand_qty,'supply'=>$row->supply_qty,'gap'=>$gap],
                    'priority'=>$gap > ($row->demand_qty*0.3) ? 'high' : 'medium',
                    'status'=>'new',
                ]);
            } elseif ($gap < 0) {
                $created[] = Recommendation::create([
                    'crop_id'=>$row->crop_id,
                    'target_role'=>'farmer',
                    'type'=>'alert',
                    'title'=>"فائض متوقع: {$cropName}",
                    'message'=>"المعروض من {$cropName} يتجاوز الطلب بفارق ".round(abs($gap),2)." وحدة. يوصى بتخطيط الكميات أو البحث عن أسواق بديلة.",
                    'evidence'=>['demand'=>$row->demand_qty,'supply'=>$row->supply_qty,'gap'=>$gap],
                    'priority'=>'medium',
                    'status'=>'new',
                ]);
            }
        }

        // 2) Best markets by latest price per crop (suggest to traders/farmers)
        $latestPrices = MarketPrice::with(['crop:id,name','market:id,name'])
            ->where('price_date','>=', now()->subDays(30)->toDateString())->get()->groupBy('crop_id');
        foreach ($latestPrices as $cropId => $prices) {
            $best = $prices->sortByDesc(fn($p)=>$p->retail_price ?? $p->wholesale_price ?? 0)->first();
            $worst = $prices->sortBy(fn($p)=>$p->retail_price ?? $p->wholesale_price ?? 0)->first();
            if (!$best || !$worst || $best->market_id === $worst->market_id) continue;
            $bestPrice = $best->retail_price ?? $best->wholesale_price;
            $worstPrice = $worst->retail_price ?? $worst->wholesale_price;
            $cropName = $best->crop?->name ?? 'محصول';
            $created[] = Recommendation::create([
                'crop_id'=>$cropId,
                'market_id'=>$best->market_id,
                'target_role'=>'trader',
                'type'=>'market',
                'title'=>"أفضل سوق لبيع {$cropName}",
                'message'=>"سوق {$best->market?->name} يقدم سعراً أفضل ({$bestPrice}) مقارنة بـ {$worst->market?->name} ({$worstPrice}) خلال آخر 30 يوماً.",
                'evidence'=>['best_market'=>$best->market?->name,'best_price'=>$bestPrice,'other_market'=>$worst->market?->name,'other_price'=>$worstPrice],
                'priority'=>'medium',
                'status'=>'new',
            ]);
        }

        // 3) Data quality / low stock alerts
        $lowStocks = InventoryRecord::with('crop:id,name')->where('status','low')->orWhere('status','out_of_stock')->limit(10)->get();
        foreach ($lowStocks as $inv) {
            $created[] = Recommendation::create([
                'crop_id'=>$inv->crop_id,
                'target_role'=>'authority',
                'type'=>'alert',
                'title'=>"تنبيه مخزون: {$inv->crop?->name}",
                'message'=>"حالة المخزون لـ {$inv->crop?->name} هي ({$inv->status}). الكمية الحالية {$inv->quantity} {$inv->unit}.",
                'evidence'=>['quantity'=>$inv->quantity,'status'=>$inv->status],
                'priority'=>$inv->status==='out_of_stock' ? 'high' : 'medium',
                'status'=>'new',
            ]);
        }

        // notify current user
        Notification::create([
            'user_id'=>$user->id,
            'title'=>'تم توليد توصيات جديدة',
            'message'=>'تم إنشاء '.count($created).' توصية بناءً على آخر البيانات المتاحة.',
            'type'=>'success',
            'link'=>'/recommendations',
        ]);

        return response()->json(['message'=>'تم توليد التوصيات','count'=>count($created)]);
    }

    public function updateStatus(Request $request, Recommendation $recommendation)
    {
        $data = $request->validate(['status'=>'required|in:new,seen,acted,dismissed']);
        $recommendation->update($data);
        return response()->json($recommendation);
    }
}
