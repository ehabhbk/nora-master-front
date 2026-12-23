<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DemandRecord;
use App\Models\Forecast;
use App\Models\ForecastResult;
use App\Models\SalesRecord;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ForecastController extends Controller
{
    public function index(Request $request)
    {
        $q = Forecast::with(['crop','region','market'])->withCount('results')->orderByDesc('id');
        if ($crop = $request->query('crop_id')) $q->where('crop_id',$crop);
        if ($status = $request->query('status')) $q->where('status',$status);
        return response()->json($q->paginate(min((int)$request->query('per_page',15),100)));
    }

    public function show(Forecast $forecast)
    {
        return response()->json($forecast->load(['crop','region','market','results' => fn($q)=>$q->orderBy('target_date')]));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'crop_id'=>'required|exists:crops,id',
            'region_id'=>'nullable|exists:regions,id',
            'market_id'=>'nullable|exists:markets,id',
            'model_type'=>'required|in:moving_average,exponential_smoothing,arima',
            'period_start'=>'required|date',
            'period_end'=>'required|date|after_or_equal:period_start',
            'horizon_days'=>'nullable|integer|min:7|max:365',
            'notes'=>'nullable|string',
        ]);
        $data['created_by'] = $request->user()->id;
        $data['status'] = 'pending';
        $forecast = Forecast::create($data);
        // run immediately for usability
        return $this->run($request, $forecast);
    }

    public function run(Request $request, Forecast $forecast)
    {
        $series = $this->buildSeries($forecast);
        $forecast->update(['input_summary'=>[
            'points'=>count($series),
            'source'=>'demand_records+sales_records',
            'period_start'=>$forecast->period_start?->toDateString(),
            'period_end'=>$forecast->period_end?->toDateString(),
        ]]);

        if (count($series) < 3) {
            $forecast->update(['status'=>'insufficient_data','notes'=>trim(($forecast->notes? $forecast->notes.' | ':'').'بيانات غير كافية للتنبؤ. يلزم 3 نقاط زمنية على الأقل.')]);
            $forecast->results()->delete();
            return response()->json($forecast->load(['crop','region','market','results']), 200);
        }

        $horizon = max(1, (int)$forecast->horizon_days);
        $values = array_column($series, 'value');
        $dates = array_column($series, 'date');
        $model = $forecast->model_type;

        $predictions = match($model) {
            'exponential_smoothing' => $this->expSmoothing($values, $horizon),
            'arima' => $this->arimaLike($values, $horizon),
            default => $this->movingAverage($values, $horizon),
        };

        $forecast->results()->delete();
        $lastDate = Carbon::parse(end($dates));
        $actualAvg = array_sum($values)/count($values);
        $variance = $this->variance($values);
        $std = sqrt($variance);
        $baseConfidence = max(35, min(90, 85 - ($std / max($actualAvg,1)) * 20));
        // reduce confidence for small samples
        $baseConfidence = $baseConfidence - max(0, (10 - count($values)) * 2.5);
        $baseConfidence = round(max(25, min(90, $baseConfidence)), 2);

        foreach ($predictions as $i => $pred) {
            $target = $lastDate->copy()->addDays($i+1);
            $margin = max($std * 0.6, $pred * 0.1);
            ForecastResult::create([
                'forecast_id'=>$forecast->id,
                'target_date'=>$target->toDateString(),
                'predicted_demand'=>round(max(0,$pred),2),
                'lower_bound'=>round(max(0,$pred-$margin),2),
                'upper_bound'=>round($pred+$margin,2),
                'confidence_percent'=>max(20, round($baseConfidence - ($i * 0.5),2)),
                'unit'=>$forecast->crop?->unit ?? 'kg',
                'notes'=>'نتيجة تقديرية بناءً على بيانات تاريخية',
            ]);
        }

        $direction = $predictions[count($predictions)-1] <=> $predictions[0];
        $trendNote = $direction === 1 ? 'اتجاه الطلب تصاعدي' : ($direction === -1 ? 'اتجاه الطلب تنازلي' : 'اتجاه الطلب مستقر');
        $forecast->update([
            'status'=>'completed',
            'parameters'=>['horizon_days'=>$horizon,'model'=>$model,'historical_points'=>count($values),'trend'=>$trendNote],
            'notes'=>trim(($forecast->notes ? $forecast->notes.' | ' : '').$trendNote.' (نتائج تقديرية وليست قيماً حقيقية).')
        ]);

        return response()->json($forecast->load(['crop','region','market','results' => fn($q)=>$q->orderBy('target_date')]));
    }

    public function destroy(Forecast $forecast)
    {
        $forecast->delete();
        return response()->json(['message'=>'تم الحذف']);
    }

    private function buildSeries(Forecast $forecast): array
    {
        $start = $forecast->period_start;
        $end = $forecast->period_end;

        $demand = DemandRecord::query()
            ->where('crop_id',$forecast->crop_id)
            ->when($forecast->region_id, fn($q)=>$q->where('region_id',$forecast->region_id))
            ->when($forecast->market_id, fn($q)=>$q->where('market_id',$forecast->market_id))
            ->where(function($q) use ($start,$end){ $q->whereBetween('period_start',[$start,$end])->orWhereBetween('period_end',[$start,$end]); })
            ->orderBy('period_start')
            ->get(['period_start','demand_quantity']);

        if ($demand->count() >= 3) {
            return $demand->map(fn($r)=>['date'=>Carbon::parse($r->period_start)->toDateString(),'value'=>(float)$r->demand_quantity])->values()->all();
        }

        // fallback to sales quantities grouped by date
        $sales = SalesRecord::query()
            ->where('crop_id',$forecast->crop_id)
            ->when($forecast->market_id, fn($q)=>$q->where('market_id',$forecast->market_id))
            ->whereBetween('sale_date',[$start,$end])
            ->selectRaw('sale_date as d, SUM(quantity) as v')
            ->groupBy('d')->orderBy('d')->get();
        return $sales->map(fn($r)=>['date'=>Carbon::parse($r->d)->toDateString(),'value'=>(float)$r->v])->values()->all();
    }

    private function movingAverage(array $values, int $horizon): array
    {
        $window = min(3, count($values));
        $series = array_values($values);
        $out = [];
        for ($i=0; $i<$horizon; $i++) {
            $slice = array_slice($series, -$window);
            $next = array_sum($slice)/count($slice);
            // small drift based on last trend
            $n = count($series);
            if ($n >= 2) {
                $drift = ($series[$n-1] - $series[$n-2]) * 0.15;
                $next += $drift;
            }
            $out[] = $next;
            $series[] = $next;
        }
        return $out;
    }

    private function expSmoothing(array $values, int $horizon): array
    {
        $alpha = 0.45;
        $level = $values[0];
        foreach ($values as $v) { $level = $alpha*$v + (1-$alpha)*$level; }
        // trend estimate
        $n = count($values);
        $trend = $n >= 2 ? ($values[$n-1] - $values[0]) / max(1,$n-1) : 0;
        $out = [];
        for ($i=1; $i<=$horizon; $i++) {
            $out[] = $level + ($trend * $i * 0.3);
        }
        return $out;
    }

    private function arimaLike(array $values, int $horizon): array
    {
        // lightweight AR(1)-like forecast on differenced series as a safe fallback
        $n = count($values);
        if ($n < 3) return $this->movingAverage($values, $horizon);
        $diffs = [];
        for ($i=1; $i<$n; $i++) $diffs[] = $values[$i]-$values[$i-1];
        $meanDiff = array_sum($diffs)/count($diffs);
        // phi estimate (clamped)
        $num=0; $den=0;
        for ($i=1; $i<count($diffs); $i++){ $num += $diffs[$i-1]*$diffs[$i]; $den += $diffs[$i-1]*$diffs[$i-1]; }
        $phi = $den != 0 ? max(-0.8, min(0.8, $num/$den)) : 0.3;
        $last = $values[$n-1];
        $lastDiff = $diffs[count($diffs)-1];
        $out = [];
        for ($i=0; $i<$horizon; $i++) {
            $nextDiff = $meanDiff + $phi * ($lastDiff - $meanDiff);
            $next = $last + $nextDiff;
            $out[] = $next;
            $last = $next;
            $lastDiff = $nextDiff;
        }
        return $out;
    }

    private function variance(array $values): float
    {
        $n = count($values);
        if ($n === 0) return 0.0;
        $mean = array_sum($values)/$n;
        $sum = 0.0;
        foreach ($values as $v) { $sum += ($v-$mean)*($v-$mean); }
        return $sum / $n;
    }
}
