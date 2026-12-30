<?php

namespace App\Services;

use App\Models\AgriculturalSeason;
use App\Models\DemandRecord;
use App\Models\Forecast;
use App\Models\ForecastResult;
use App\Models\InventoryRecord;
use App\Models\Market;
use App\Models\MarketPrice;
use App\Models\ProductionRecord;
use App\Models\SalesRecord;
use App\Models\WeatherRecord;
use App\Support\NorthernState;
use Illuminate\Support\Carbon;

/**
 * خوارزمية تنقيب البيانات متعددة العوامل للتنبؤ بالطلب الزراعي:
 *   Feature Mining (حركة العام السابق + الموسم + الأمطار/المناخ + الأسعار + العرض/الطلب)
 *   -> انحدار Ridge متعدد المتغيرات بعد توحيد المقاييس (z-score)
 *   -> تحقق زمني (Backtest) لحساب خطأ التوقع
 *   -> تصحيح اتجاه البقايا (Damped Holt on Residuals)
 *   -> فترات ثقة تتسع مع الأفق + تفسير أوزان العوامل ومعامل التفسير R²
 *
 * لا تُعرض أي أرقام تنبؤية إذا لم تتوفر شروط البيانات الكافية.
 */
final class MultiFactorForecaster
{
    public const FEATURE_LABELS = [
        'yoy_demand'       => 'حركة السوق في العام السابق',
        'gap_prev_year'    => 'فجوة العرض والطلب في العام السابق',
        'supply'           => 'المعروض الحالي',
        'price_level'      => 'مستوى السعر',
        'price_change'     => 'تغير السعر ومرونة الطلب',
        'rainfall'         => 'هطول الأمطار',
        'rainfall_anomaly' => 'انحراف الأمطار (أثر المناخ)',
        'temperature'      => 'درجة الحرارة',
        'temp_anomaly'     => 'انحراف الحرارة (تغير المناخ)',
        'season_index'     => 'المؤشر الموسمي',
        'season_type'      => 'نوع الموسم الزراعي',
        'time_trend'       => 'الاتجاه الزمني العام',
    ];

    private const MIN_MONTHS = 12;
    private const MIN_YOY_MONTHS = 6;
    private const MIN_EXOGENOUS_FACTORS = 2;
    private const LAMBDA = 1.8;
    private const DAMPING = 0.8;

    public function generate(Forecast $forecast): Forecast
    {
        $forecast->load('crop');
        $start = Carbon::parse($forecast->period_start)->startOfMonth();
        $end = Carbon::parse($forecast->period_end)->startOfMonth();
        if ($end->lt($start)) {
            [$start, $end] = [$end, $start];
        }
        // حد أقصى 60 شهراً لضمان أداء مستقر
        if ($start->diffInMonths($end) > 59) {
            $start = $end->copy()->subMonths(59);
        }

        $horizonMonths = max(1, min(12, (int) ceil(((int) $forecast->horizon_days) / 30)));
        $scope = $this->resolveScope($forecast);
        $grid = $this->buildGrid($start, $end);
        $n = count($grid);
        $totalIndices = $n + $horizonMonths;

        $observed = $this->loadMonthlyObservations($forecast->crop_id, $grid, $scope);
        $seasonTypes = $this->loadSeasonTypes();

        // استيفاء السلاسل المفقودة خطياً مع الاحتفاظ بعدد النقاط الحقيقية
        $y = $this->interpolate($observed['y']);
        $demand = $this->interpolate($observed['demand']);
        $supplied = $this->interpolate($observed['supplied']);
        $supply = $this->interpolate($observed['supply']);
        $price = $this->interpolate($observed['price']);
        $rain = $this->interpolate($observed['rain']);
        $temp = $this->interpolate($observed['temp']);

        $knownY = $this->nonNullCount($observed['y']);
        $yoyMonths = $this->countYoY($observed['y'], $n);
        $priceMonths = $this->nonNullCount($observed['price']);
        $weatherMonths = max($this->nonNullCount($observed['rain']), $this->nonNullCount($observed['temp']));
        $supplyMonths = max($this->nonNullCount($observed['supplied']), $this->nonNullCount($observed['production']), $this->nonNullCount($observed['inventory']));
        $exogenousFactors = ($priceMonths >= self::MIN_YOY_MONTHS ? 1 : 0)
            + ($weatherMonths >= self::MIN_YOY_MONTHS ? 1 : 0)
            + ($supplyMonths >= self::MIN_YOY_MONTHS ? 1 : 0);

        $missing = [];
        if ($n < self::MIN_MONTHS) {
            $missing[] = 'يلزم 12 شهراً تاريخياً على الأقل للتنبؤ متعدد العوامل (المتاح: ' . $n . ' شهراً)';
        }
        if ($knownY < 8) {
            $missing[] = 'سجلات الطلب/المبيعات الحقيقية غير كافية (المتاح: ' . $knownY . ' شهراً)';
        }
        if ($yoyMonths < self::MIN_YOY_MONTHS) {
            $missing[] = 'لا تتوفر بيانات كافية عن حركة السوق في العام السابق (يلزم 6 أشهر على الأقل من فترة 12 شهراً سابقة)';
        }
        if ($exogenousFactors < self::MIN_EXOGENOUS_FACTORS) {
            $missing[] = 'يلزم عاملان على الأقل من: أسعار السوق، الأمطار والمناخ، العرض والإنتاج (الأسعار: ' . $priceMonths . '، الطقس: ' . $weatherMonths . '، العرض: ' . $supplyMonths . ')';
        }

        $inputSummary = [
            'months'             => $n,
            'training_from'      => $grid[0]->toDateString(),
            'training_to'        => $grid[$n - 1]->toDateString(),
            'horizon_months'     => $horizonMonths,
            'known_demand_months' => $knownY,
            'yoy_months'         => $yoyMonths,
            'price_months'       => $priceMonths,
            'weather_months'     => $weatherMonths,
            'supply_months'      => $supplyMonths,
            'sources'            => ['demand_records', 'sales_records', 'production_records', 'inventory_records', 'market_prices', 'weather_records', 'agricultural_seasons'],
            'scope'              => [
                'state'   => NorthernState::STATE_NAME,
                'region'  => $forecast->region?->name,
                'market'  => $forecast->market?->name,
            ],
        ];

        if ($missing !== []) {
            $forecast->update([
                'input_summary' => $inputSummary,
                'status'        => 'insufficient_data',
                'parameters'    => ['model' => 'multifactor_ridge', 'missing_requirements' => $missing],
                'notes'         => 'بيانات غير كافية لتشغيل خوارزمية التنقيب متعددة العوامل، لذا لا تُعرض توقعات مضللة. النواقص: ' . implode('؛ ', $missing) . '.',
            ]);
            $forecast->results()->delete();
            return $forecast->fresh(['crop', 'region', 'market', 'results']);
        }

        $features = $this->buildFeatureMatrix(
            $grid, $totalIndices, $y, $demand, $supplied, $supply, $price, $rain, $temp, $seasonTypes
        );
        $keys = array_keys(self::FEATURE_LABELS);

        // النموذج النهائي على كامل الفترة التاريخية
        $model = $this->fitRidge($features, $y, 0, $n - 1, $keys);
        $predTrain = $this->predictWithModel($model, $features, range(0, $n - 1), $keys);

        $sse = 0.0;
        $sst = 0.0;
        $meanActual = $this->mean(array_slice($y, 0, $n));
        for ($i = 0; $i < $n; $i++) {
            $sse += ($y[$i] - $predTrain[$i]) ** 2;
            $sst += ($y[$i] - $meanActual) ** 2;
        }
        $r2 = $sst > 0 ? max(0.0, min(1.0, 1 - $sse / $sst)) : 0.0;
        $residualStd = sqrt($sse / max(1, $n - count($keys) - 1));

        // تحقق زمني: استبعاد آخر 2-3 أشهر وإعادة التدريب عليها
        $backtest = $this->backtest($features, $y, $grid, $n, $keys);

        // أوزان العوامل (معاملات قياسية مفسّرة)
        $contributions = [];
        foreach ($keys as $k) {
            $contributions[$k] = abs($model['betas'][$k]) * $model['stds'][$k];
        }
        $totalContribution = max(array_sum($contributions), 1e-9);
        arsort($contributions);
        $featureWeights = [];
        foreach ($contributions as $k => $v) {
            $featureWeights[] = [
                'key'       => $k,
                'label'     => self::FEATURE_LABELS[$k],
                'weight'    => round(($v / $totalContribution) * 100, 2),
                'direction' => $model['betas'][$k] >= 0 ? 'طردي' : 'عكسي',
                'coefficient' => round($model['betas'][$k], 4),
            ];
        }
        $dominant = $featureWeights[0];

        // تصحيح اتجاه البقايا (Holt مخمّد)
        $residuals = [];
        for ($i = $n - min(6, $n); $i < $n; $i++) {
            $residuals[] = $y[$i] - $predTrain[$i];
        }
        $residualSlope = $this->linearSlope($residuals);

        $futureIndices = range($n, $totalIndices - 1);
        $predFuture = $this->predictWithModel($model, $features, $futureIndices, $keys);

        $forecast->results()->delete();
        $unit = $forecast->crop?->unit ?: 'كجم';
        $confidenceCap = $backtest !== null ? 92 : 65;

        foreach ($futureIndices as $step => $index) {
            $h = $step + 1;
            $dampedTrend = $residualSlope * $this->dampedSum($h);
            $base = max(0.0, $predFuture[$index]);
            $trendCorrection = max(-0.35 * $base, min(0.35 * $base, $dampedTrend));
            $prediction = max(0.0, $base + $trendCorrection);

            $margin = 1.96 * $residualStd * sqrt(1 + $h / 6.0);
            $confidence = 58 + 32 * $r2 - min(28, ($backtest['mape'] ?? 20) * 0.35)
                - max(0, (18 - $n) * 1.5) - ($h - 1) * 2.2;
            $confidence = round(max(25, min($confidenceCap, $confidence)), 2);

            $targetDate = $grid[0]->copy()->addMonths($index)->endOfMonth()->toDateString();
            $seasonIdx = $features['season_index'][$index];

            ForecastResult::create([
                'forecast_id'        => $forecast->id,
                'target_date'        => $targetDate,
                'predicted_demand'   => round($prediction, 2),
                'lower_bound'        => round(max(0, $prediction - $margin), 2),
                'upper_bound'        => round($prediction + $margin, 2),
                'confidence_percent' => $confidence,
                'unit'               => $unit,
                'notes'              => 'تقدير شهري | المؤشر الموسمي: ' . round($seasonIdx, 2)
                    . ' | العامل الأكثر تأثيراً: ' . $dominant['label'],
            ]);
        }

        $direction = $predFuture[end($futureIndices)] <=> $predFuture[$futureIndices[0]];
        $trendNote = $direction === 1 ? 'اتجاه الطلب تصاعدي' : ($direction === -1 ? 'اتجاه الطلب تنازلي' : 'اتجاه الطلب مستقر');

        $parameters = [
            'model'            => 'multifactor_ridge',
            'algorithm'        => 'تنقيب بيانات متعدد العوامل: استخراج سمات الموسم والعام السابق والأمطار والمناخ والأسعار والعرض، ثم انحدار Ridge وتصحيح اتجاه البقايا',
            'lambda'           => self::LAMBDA,
            'r2'               => round($r2, 4),
            'residual_std'     => round($residualStd, 2),
            'backtest'         => $backtest,
            'feature_weights'  => $featureWeights,
            'dominant_factor'  => $dominant['label'],
            'season_index'     => array_map(fn($v) => round($v, 3), $this->seasonIndices($y, $n)),
            'trend'            => $trendNote,
            'horizon_months'   => $horizonMonths,
            'disclaimer'       => 'نتائج تقديرية مستخلصة من البيانات التاريخية وليست قيماً حقيقية.',
        ];

        $rainWeight = (float) ($featureWeights[array_search('rainfall', array_column($featureWeights, 'key'), true)]['weight'] ?? 0)
            + (float) ($featureWeights[array_search('rainfall_anomaly', array_column($featureWeights, 'key'), true)]['weight'] ?? 0);
        $climateNote = $rainWeight < 3
            ? 'يُظهر التنقيب محدودية أثر هطول الأمطار في مناخ الولاية الشمالية شبه الجاف مقارنة بحركة العام السابق والمعروض.'
            : 'يُظهر التنقيب أثراً ملموساً لهطول الأمطار وتغير المناخ على الطلب في هذه الفترة.';

        $notes = 'خوارزمية تنقيب متعددة العوامل (Ridge موسمي + تصحيح اتجاه البقايا): '
            . 'معامل التفسير R² = ' . round($r2, 3)
            . ($backtest ? ' | خطأ التحقق الزمني MAPE = ' . $backtest['mape'] . '%' : '')
            . ' | أبرز العوامل المؤثرة: ' . implode('، ', array_slice(array_column($featureWeights, 'label'), 0, 3))
            . ' | ' . $climateNote
            . ' | ' . $trendNote
            . ' | النتائج تقديرية وليست قيماً حقيقية.';

        $parameters['climate_interpretation'] = $climateNote;

        $forecast->update([
            'status'        => 'completed',
            'input_summary' => $inputSummary,
            'parameters'    => $parameters,
            'notes'         => $notes,
        ]);

        return $forecast->fresh(['crop', 'region', 'market', 'results' => fn($q) => $q->orderBy('target_date')]);
    }

    private function resolveScope(Forecast $forecast): array
    {
        if ($forecast->market_id) {
            $market = Market::findOrFail($forecast->market_id);
            return [
                'region_ids'  => [$market->region_id],
                'market_ids'  => [$market->id],
            ];
        }

        $regionIds = $forecast->region_id ? [$forecast->region_id] : NorthernState::regionIds();
        $marketIds = Market::whereIn('region_id', $regionIds)->pluck('id')->map('intval')->all();

        return ['region_ids' => $regionIds, 'market_ids' => $marketIds];
    }

    private function buildGrid(Carbon $start, Carbon $end): array
    {
        $grid = [];
        $cursor = $start->copy()->startOfMonth();
        while ($cursor->lte($end) && count($grid) < 60) {
            $grid[] = $cursor->copy();
            $cursor->addMonth();
        }
        return $grid;
    }

    private function loadMonthlyObservations(int $cropId, array $grid, array $scope): array
    {
        $keys = array_map(fn($d) => $d->format('Y-m'), $grid);
        $keyToIndex = array_flip($keys);
        $from = $grid[0]->copy()->startOfMonth();
        $to = $grid[count($grid) - 1]->copy()->endOfMonth();
        $n = count($grid);

        $out = [
            'y' => array_fill(0, $n, null), 'demand' => array_fill(0, $n, null),
            'supplied' => array_fill(0, $n, null), 'sales' => array_fill(0, $n, null),
            'supply' => array_fill(0, $n, null), 'price' => array_fill(0, $n, null),
            'rain' => array_fill(0, $n, null), 'temp' => array_fill(0, $n, null),
            'production' => array_fill(0, $n, null), 'inventory' => array_fill(0, $n, null),
        ];
        $sum = [];
        $cnt = [];
        foreach (array_keys($out) as $field) {
            $sum[$field] = array_fill(0, $n, 0.0);
            $cnt[$field] = array_fill(0, $n, 0);
        }

        $add = function (string $field, int $index, float $value) use (&$sum, &$cnt): void {
            if ($index < 0 || $index >= count($sum[$field])) return;
            $sum[$field][$index] += $value;
            $cnt[$field][$index]++;
        };

        // الطلب والعرض المسجل (يُوزَّع بالتساوي إذا امتد السجل عدة أشهر)
        $demandRows = DemandRecord::query()
            ->where('crop_id', $cropId)
            ->where(function ($q) use ($from, $to) {
                $q->whereBetween('period_start', [$from, $to])->orWhereBetween('period_end', [$from, $to]);
            })
            ->when($scope['market_ids'], fn($q) => $q->whereIn('market_id', $scope['market_ids']))
            ->when(!$scope['market_ids'], fn($q) => $q->whereIn('region_id', $scope['region_ids']))
            ->get(['period_start', 'period_end', 'demand_quantity', 'supplied_quantity']);

        foreach ($demandRows as $row) {
            $s = Carbon::parse($row->period_start)->startOfMonth();
            $e = Carbon::parse($row->period_end)->startOfMonth();
            if ($e->lt($s)) $e = $s->copy();
            $span = min(12, $s->diffInMonths($e) + 1);
            for ($k = 0; $k < $span; $k++) {
                $idx = $keyToIndex[$s->copy()->addMonths($k)->format('Y-m')] ?? null;
                if ($idx === null) continue;
                $add('demand', $idx, (float) $row->demand_quantity / $span);
                $add('supplied', $idx, (float) ($row->supplied_quantity ?? 0) / $span);
            }
        }

        // المبيعات الفعلية
        $salesRows = SalesRecord::query()
            ->where('crop_id', $cropId)
            ->whereBetween('sale_date', [$from, $to])
            ->whereIn('market_id', $scope['market_ids'])
            ->get(['sale_date', 'quantity']);
        foreach ($salesRows as $row) {
            $idx = $keyToIndex[Carbon::parse($row->sale_date)->format('Y-m')] ?? null;
            if ($idx !== null) $add('sales', $idx, (float) $row->quantity);
        }

        // الأسعار
        $priceRows = MarketPrice::query()
            ->where('crop_id', $cropId)
            ->whereBetween('price_date', [$from, $to])
            ->whereIn('market_id', $scope['market_ids'])
            ->get(['price_date', 'wholesale_price', 'retail_price']);
        foreach ($priceRows as $row) {
            $price = $row->retail_price ?? $row->wholesale_price;
            if ($price === null) continue;
            $idx = $keyToIndex[Carbon::parse($row->price_date)->format('Y-m')] ?? null;
            if ($idx !== null) $add('price', $idx, (float) $price);
        }

        // الأمطار والحرارة والرطوبة (أثر المناخ)
        $weatherRows = WeatherRecord::query()
            ->whereBetween('record_date', [$from, $to])
            ->whereIn('region_id', $scope['region_ids'])
            ->get(['record_date', 'rainfall_mm', 'temperature_avg']);
        foreach ($weatherRows as $row) {
            $idx = $keyToIndex[Carbon::parse($row->record_date)->format('Y-m')] ?? null;
            if ($idx === null) continue;
            if ($row->rainfall_mm !== null) $add('rain', $idx, (float) $row->rainfall_mm);
            if ($row->temperature_avg !== null) $add('temp', $idx, (float) $row->temperature_avg);
        }

        // الإنتاج (العرض الزراعي)
        $prodRows = ProductionRecord::query()
            ->where('crop_id', $cropId)
            ->whereBetween('harvest_date', [$from, $to])
            ->whereHas('farm', fn($q) => $q->whereIn('region_id', $scope['region_ids']))
            ->get(['harvest_date', 'actual_quantity', 'expected_quantity']);
        foreach ($prodRows as $row) {
            $idx = $keyToIndex[Carbon::parse($row->harvest_date)->format('Y-m')] ?? null;
            if ($idx !== null) $add('production', $idx, (float) ($row->actual_quantity ?? $row->expected_quantity ?? 0));
        }

        // المخزون (العرض المتاح)
        $invRows = InventoryRecord::query()
            ->where('crop_id', $cropId)
            ->whereBetween('last_updated_date', [$from, $to])
            ->where(function ($q) use ($scope) {
                $q->whereIn('market_id', $scope['market_ids'])
                  ->orWhereHas('farm', fn($f) => $f->whereIn('region_id', $scope['region_ids']));
            })
            ->get(['last_updated_date', 'quantity']);
        foreach ($invRows as $row) {
            $idx = $keyToIndex[Carbon::parse($row->last_updated_date)->format('Y-m')] ?? null;
            if ($idx !== null) $add('inventory', $idx, (float) $row->quantity);
        }

        $quantityFields = ['demand', 'supplied', 'sales', 'production', 'inventory'];
        foreach ($sum as $field => $values) {
            for ($i = 0; $i < $n; $i++) {
                if ($cnt[$field][$i] === 0) continue;
                // الكميات تُجمع عبر الأسواق/المزارع، بينما الأسعار والأمطار والحرارة تُمتوسط
                $out[$field][$i] = in_array($field, $quantityFields, true)
                    ? $values[$i]
                    : ($values[$i] / $cnt[$field][$i]);
            }
        }

        for ($i = 0; $i < $n; $i++) {
            $out['y'][$i] = $out['demand'][$i] !== null ? $out['demand'][$i] : $out['sales'][$i];
            $prodInv = ($out['production'][$i] ?? 0) + ($out['inventory'][$i] ?? 0);
            if ($out['supplied'][$i] !== null) {
                $out['supply'][$i] = $out['supplied'][$i] > 0 ? $out['supplied'][$i] : (($prodInv > 0) ? $prodInv : null);
            } else {
                $out['supply'][$i] = $prodInv > 0 ? $prodInv : null;
            }
        }

        return $out;
    }

    private function buildFeatureMatrix(
        array $grid, int $totalIndices, array $y, array $demand, array $supplied,
        array $supply, array $price, array $rain, array $temp, array $seasonTypes
    ): array {
        $n = count($grid);
        $keys = array_keys(self::FEATURE_LABELS);
        $features = [];
        foreach ($keys as $k) $features[$k] = array_fill(0, $totalIndices, 0.0);

        $seasonIdx = $this->seasonIndices($y, $n);
        $meanRain = $this->mean($this->compact($rain));
        $meanTemp = $this->mean($this->compact($temp));
        $meanPrice = max($this->mean($this->compact($price)), 1e-6);
        $meanSupply = max($this->mean($this->compact($supply)), 1e-6);
        $lastCalMonth = $grid[$n - 1]->month;
        $lastY = $y[$n - 1] ?? $this->mean($this->compact($y));
        $lastSupply = $supply[$n - 1] ?? $meanSupply;
        $lastPrice = $price[$n - 1] ?? $meanPrice;
        $lastGap = ($demand[$n - 1] ?? 0) - ($supplied[$n - 1] ?? 0);

        // فصل الاتجاه العام (تضخم/نمو) عن الموسمية قبل استخراج النسب الشهرية
        $priceTrend = max(-0.02, min(0.02, $this->linearSlope($this->compact($price)) / $meanPrice));
        $supplyTrend = max(-0.02, min(0.02, $this->linearSlope($this->compact($supply)) / $meanSupply));
        $priceDetrended = $supplyDetrended = array_fill(0, $n, null);
        for ($i = 0; $i < $n; $i++) {
            $dp = 1 + $priceTrend * ($i - ($n - 1) / 2.0);
            $ds = 1 + $supplyTrend * ($i - ($n - 1) / 2.0);
            if ($price[$i] !== null) $priceDetrended[$i] = $price[$i] / max($dp, 0.01);
            if ($supply[$i] !== null) $supplyDetrended[$i] = $supply[$i] / max($ds, 0.01);
        }

        $climatology = ['rain' => [], 'temp' => [], 'price' => [], 'supply' => []];
        for ($m = 1; $m <= 12; $m++) {
            $climatology['rain'][$m] = $this->calendarMean($grid, $rain, $m, $meanRain);
            $climatology['temp'][$m] = $this->calendarMean($grid, $temp, $m, $meanTemp);
            $climatology['price'][$m] = $this->calendarRatio($grid, $priceDetrended, $m, $meanPrice);
            $climatology['supply'][$m] = $this->calendarRatio($grid, $supplyDetrended, $m, $meanSupply);
        }
        $seasonRatioLast = max($climatology['price'][$lastCalMonth], 0.01);
        $supplyRatioLast = max($climatology['supply'][$lastCalMonth], 0.01);

        for ($i = 0; $i < $totalIndices; $i++) {
            $date = $grid[0]->copy()->addMonths($i);
            $m = $date->month;
            $isFuture = $i >= $n;

            // طلب العام السابق لنفس الشهر (حركة السوق السنوية)
            $yoy = null;
            if ($i - 12 >= 0 && $i - 12 < $n) {
                $yoy = $y[$i - 12];
            } elseif ($isFuture) {
                $yoy = $lastY * ($seasonIdx[$m] / max($seasonIdx[$lastCalMonth], 0.01));
            }

            // فجوة العرض/الطلب في العام السابق
            $gapPrev = null;
            if ($i - 12 >= 0 && $i - 12 < $n) {
                $d = $demand[$i - 12];
                $s = $supplied[$i - 12];
                if ($d !== null && $s !== null) $gapPrev = $d - $s;
            }
            if ($gapPrev === null && $isFuture) {
                $gapPrev = $lastGap * ($seasonIdx[$m] / max($seasonIdx[$lastCalMonth], 0.01));
            }

            $fSupply = $isFuture
                ? $this->projectedValue($grid, $supply, $i, $lastSupply, $climatology['supply'], $supplyRatioLast, $supplyTrend, $n)
                : ($supply[$i] ?? ($supply[$i - 1] ?? $meanSupply));

            $fPrice = $isFuture
                ? $this->projectedPrice($grid, $price, $i, $lastPrice, $climatology['price'], $seasonRatioLast, $priceTrend, $n)
                : ($price[$i] ?? ($price[$i - 1] ?? $meanPrice));

            $prevPrice = $isFuture
                ? ($i > $n ? $this->projectedPrice($grid, $price, $i - 1, $lastPrice, $climatology['price'], $seasonRatioLast, $priceTrend, $n) : $lastPrice)
                : ($price[$i - 1] ?? null);
            $priceChange = ($prevPrice !== null && $prevPrice > 0)
                ? (($fPrice - $prevPrice) / $prevPrice) * 100
                : 0.0;

            $fRain = $isFuture ? $climatology['rain'][$m] : ($rain[$i] ?? $meanRain);
            $fTemp = $isFuture ? $climatology['temp'][$m] : ($temp[$i] ?? $meanTemp);

            $features['yoy_demand'][$i] = $yoy ?? 0.0;
            $features['gap_prev_year'][$i] = $gapPrev ?? 0.0;
            $features['supply'][$i] = $fSupply;
            $features['price_level'][$i] = $fPrice;
            $features['price_change'][$i] = $priceChange;
            $features['rainfall'][$i] = $fRain;
            $features['rainfall_anomaly'][$i] = $fRain - $meanRain;
            $features['temperature'][$i] = $fTemp;
            $features['temp_anomaly'][$i] = $fTemp - $meanTemp;
            $features['season_index'][$i] = $seasonIdx[$m];
            $features['season_type'][$i] = $seasonTypes[$m];
            $features['time_trend'][$i] = $i - ($n - 1) / 2.0;
        }

        return $features;
    }

    private function projectedPrice(array $grid, array $price, int $index, float $lastPrice, array $seasonRatio, float $ratioLast, float $trend, int $n): float
    {
        if ($index < count($grid) && $price[$index] !== null) return $price[$index];
        $date = $grid[0]->copy()->addMonths($index);
        return $this->projectedValue($grid, $price, $index, $lastPrice, $seasonRatio, $ratioLast, $trend, $n);
    }

    private function projectedValue(array $grid, array $observed, int $index, float $lastValue, array $seasonRatio, float $ratioLast, float $trend, int $n): float
    {
        if ($index < count($grid) && $observed[$index] !== null) return $observed[$index];
        $date = $grid[0]->copy()->addMonths($index);
        $growth = (1 + $trend) ** max(1, $index - ($n - 1));
        return $lastValue * $growth * ($seasonRatio[$date->month] / $ratioLast);
    }

    /** انحدار Ridge بعد توحيد المقاييس (z-score) وتركيز الهدف */
    private function fitRidge(array $features, array $y, int $from, int $to, array $keys): array
    {
        $indices = range($from, $to);
        $p = count($keys);
        $meanY = $this->mean(array_map(fn($i) => $y[$i], $indices));
        $scale = max(abs($meanY), 1.0);
        $yCentered = [];
        foreach ($indices as $i) {
            $yCentered[] = ($y[$i] / $scale) - ($meanY / $scale);
        }

        $means = [];
        $stds = [];
        foreach ($keys as $k) {
            $vals = array_map(fn($i) => $features[$k][$i], $indices);
            $means[$k] = $this->mean($vals);
            $stds[$k] = max($this->std($vals), 1e-6);
        }

        $z = [];
        foreach ($indices as $i) {
            $row = [];
            foreach ($keys as $k) {
                $row[] = ($features[$k][$i] - $means[$k]) / $stds[$k];
            }
            $z[] = $row;
        }

        $lambda = self::LAMBDA;
        $betas = null;
        for ($attempt = 0; $attempt < 4 && $betas === null; $attempt++) {
            $A = [];
            $b = [];
            for ($a = 0; $a < $p; $a++) {
                $b[$a] = 0.0;
                $A[$a] = array_fill(0, $p, 0.0);
                for ($c = 0; $c < $p; $c++) {
                    $s = 0.0;
                    foreach ($z as $ri => $row) $s += $row[$a] * $row[$c];
                    $A[$a][$c] = $s + ($a === $c ? $lambda : 0.0);
                }
                foreach ($z as $ri => $row) $b[$a] += $row[$a] * $yCentered[$ri];
            }
            $betas = $this->solveLinearSystem($A, $b);
            $lambda *= 10;
        }
        if ($betas === null) {
            $betas = array_fill(0, $p, 0.0);
        }

        $betaMap = [];
        foreach ($keys as $idx => $k) {
            $betaMap[$k] = $betas[$idx];
        }

        return [
            'betas' => $betaMap,
            'means' => $means,
            'stds'  => $stds,
            'mean_y' => $meanY,
            'scale'  => $scale,
        ];
    }

    private function predictWithModel(array $model, array $features, array $indices, array $keys): array
    {
        $out = [];
        foreach ($indices as $i) {
            $centeredNorm = 0.0;
            foreach ($keys as $k) {
                $z = ($features[$k][$i] - $model['means'][$k]) / $model['stds'][$k];
                $centeredNorm += $model['betas'][$k] * $z;
            }
            // الانحدار تُعلَّم على الهدف المُركَّز والمُوحَّد: y/scale - mean_y/scale
            $out[$i] = max(0.0, $model['mean_y'] + $centeredNorm * $model['scale']);
        }
        return $out;
    }

    private function backtest(array $features, array $y, array $grid, int $n, array $keys): ?array
    {
        $holdout = min(3, max(2, (int) floor($n / 6)));
        if ($n - $holdout < 8) return null;

        $trainTo = $n - $holdout - 1;
        // إعادة حساب المؤشر الموسمي من بيانات التدريب فقط لمنع تسريب معلومات الأشهر المختبرة
        $localFeatures = $features;
        $trainSeasonIdx = $this->seasonIndices($y, $trainTo + 1);
        for ($i = 0; $i < $n; $i++) {
            $localFeatures['season_index'][$i] = $trainSeasonIdx[$grid[$i]->month];
        }

        $model = $this->fitRidge($localFeatures, $y, 0, $trainTo, $keys);
        $testIndices = range($trainTo + 1, $n - 1);
        $preds = $this->predictWithModel($model, $localFeatures, $testIndices, $keys);

        $ape = [];
        $sse = 0.0;
        $sst = 0.0;
        $actual = array_map(fn($i) => $y[$i], $testIndices);
        $meanActual = $this->mean($actual);
        foreach ($testIndices as $i) {
            $ape[] = abs($y[$i] - $preds[$i]) / max(abs($y[$i]), 1e-6) * 100;
            $sse += ($y[$i] - $preds[$i]) ** 2;
            $sst += ($y[$i] - $meanActual) ** 2;
        }
        $mape = round(array_sum($ape) / count($ape), 2);
        $r2 = $sst > 0 ? max(0.0, min(1.0, 1 - $sse / $sst)) : 0.0;

        return [
            'holdout_months' => $holdout,
            'train_from'     => $grid[0]->toDateString(),
            'train_to'       => $grid[$trainTo]->toDateString(),
            'test_from'      => $grid[$trainTo + 1]->toDateString(),
            'test_to'        => $grid[$n - 1]->toDateString(),
            'mape'           => $mape,
            'r2'             => round($r2, 4),
            'method'         => 'تحقق زمني باستبعاد آخر أشهر وإعادة التدريب ثم مقارنة التوقع بالفعلي',
        ];
    }

    private function solveLinearSystem(array $A, array $b): ?array
    {
        $n = count($b);
        for ($i = 0; $i < $n; $i++) {
            $pivot = $i;
            for ($r = $i + 1; $r < $n; $r++) {
                if (abs($A[$r][$i]) > abs($A[$pivot][$i])) $pivot = $r;
            }
            if (abs($A[$pivot][$i]) < 1e-10) return null;
            if ($pivot !== $i) {
                [$A[$i], $A[$pivot]] = [$A[$pivot], $A[$i]];
                [$b[$i], $b[$pivot]] = [$b[$pivot], $b[$i]];
            }
            $div = $A[$i][$i];
            for ($c = $i; $c < $n; $c++) $A[$i][$c] /= $div;
            $b[$i] /= $div;
            for ($r = 0; $r < $n; $r++) {
                if ($r === $i) continue;
                $factor = $A[$r][$i];
                for ($c = $i; $c < $n; $c++) $A[$r][$c] -= $factor * $A[$i][$c];
                $b[$r] -= $factor * $b[$i];
            }
        }
        return $b;
    }

    private function seasonIndices(array $y, int $n): array
    {
        $meanY = max($this->mean($this->compact(array_slice($y, 0, $n))), 1e-6);
        $byMonth = [];
        for ($m = 1; $m <= 12; $m++) $byMonth[$m] = [];
        for ($i = 0; $i < $n; $i++) {
            if ($y[$i] === null) continue;
            $byMonth[$i % 12 + 1][] = $y[$i] / $meanY;
        }
        $out = [];
        for ($m = 1; $m <= 12; $m++) {
            $out[$m] = $byMonth[$m] !== [] ? $this->mean($byMonth[$m]) : 1.0;
        }
        return $out;
    }

    private function loadSeasonTypes(): array
    {
        $types = [];
        $seasons = AgriculturalSeason::orderBy('start_date')->get(['name', 'start_date', 'end_date']);
        for ($m = 1; $m <= 12; $m++) {
            $mid = Carbon::create(2025, $m, 15);
            $type = ($m >= 6 && $m <= 10) ? 1.0 : 0.0;
            foreach ($seasons as $season) {
                if ($mid->between(Carbon::parse($season->start_date), Carbon::parse($season->end_date))) {
                    $type = str_contains($season->name, 'صيفي') ? 1.0 : (str_contains($season->name, 'شتوي') ? 0.0 : 0.5);
                    break;
                }
            }
            $types[$m] = $type;
        }
        return $types;
    }

    private function calendarMean(array $grid, array $vals, int $month, float $fallback): float
    {
        $bucket = [];
        foreach ($grid as $i => $d) {
            if ($d->month === $month && $vals[$i] !== null) $bucket[] = $vals[$i];
        }
        return $bucket !== [] ? $this->mean($bucket) : $fallback;
    }

    private function calendarRatio(array $grid, array $vals, int $month, float $mean): float
    {
        $bucket = [];
        foreach ($grid as $i => $d) {
            if ($d->month === $month && $vals[$i] !== null) $bucket[] = $vals[$i] / $mean;
        }
        return $bucket !== [] ? $this->mean($bucket) : 1.0;
    }

    private function interpolate(array $values): array
    {
        $n = count($values);
        $known = [];
        foreach ($values as $i => $v) if ($v !== null) $known[$i] = $v;
        if ($known === []) return array_fill(0, $n, null);
        $out = $values;
        $indices = array_keys($known);
        for ($i = 0; $i < $n; $i++) {
            if ($out[$i] !== null) continue;
            $prev = null;
            $next = null;
            foreach ($indices as $k) {
                if ($k < $i) $prev = $k;
                if ($k > $i && $next === null) $next = $k;
            }
            if ($prev !== null && $next !== null) {
                $out[$i] = $known[$prev] + ($known[$next] - $known[$prev]) * (($i - $prev) / ($next - $prev));
            } elseif ($prev !== null) {
                $out[$i] = $known[$prev];
            } elseif ($next !== null) {
                $out[$i] = $known[$next];
            }
        }
        return $out;
    }

    private function countYoY(array $values, int $n): int
    {
        $c = 0;
        for ($i = 12; $i < $n; $i++) {
            if ($values[$i] !== null && $values[$i - 12] !== null) $c++;
        }
        return $c;
    }

    private function nonNullCount(array $values): int
    {
        return count($this->compact($values));
    }

    private function compact(array $values): array
    {
        return array_values(array_filter($values, fn($v) => $v !== null));
    }

    private function mean(array $values): float
    {
        return $values !== [] ? array_sum($values) / count($values) : 0.0;
    }

    private function std(array $values): float
    {
        if (count($values) < 2) return 0.0;
        $m = $this->mean($values);
        $s = 0.0;
        foreach ($values as $v) $s += ($v - $m) ** 2;
        return sqrt($s / count($values));
    }

    private function linearSlope(array $values): float
    {
        $n = count($values);
        if ($n < 2) return 0.0;
        $xMean = ($n - 1) / 2.0;
        $yMean = $this->mean($values);
        $num = 0.0;
        $den = 0.0;
        foreach ($values as $i => $v) {
            $num += ($i - $xMean) * ($v - $yMean);
            $den += ($i - $xMean) ** 2;
        }
        return $den > 0 ? $num / $den : 0.0;
    }

    private function dampedSum(int $h): float
    {
        $sum = 0.0;
        for ($k = 1; $k <= $h; $k++) $sum += self::DAMPING ** $k;
        return $sum;
    }
}
