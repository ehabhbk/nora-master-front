<?php

namespace Database\Seeders;

use App\Models\{
    AgriculturalSeason, ConsumerPreference, ConsumerProfile, ConsumerSurvey, Crop, CropCategory,
    DataQualityReport, DataSource, DemandRecord, Farm, Farmer, Forecast, InventoryRecord, Market,
    MarketPrice, Notification, ProductionRecord, Recommendation, Region, SalesRecord, SurveyQuestion,
    SurveyResponse, SystemSetting, User, WeatherRecord, Role
};
use App\Services\MultiFactorForecaster;
use App\Support\NorthernState;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * بيانات تجريبية مقصورة بالكامل على الولاية الشمالية ومحلياتها وأسواقها،
 * على مدى 24 شهراً لتغذية خوارزمية التنبؤ متعددة العوامل ببيانات حقيقية البنية:
 * حركة العام السابق، الموسم، الأمطار والمناخ، الأسعار، العرض والطلب.
 */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $now = Carbon::now();
        $start = $now->copy()->startOfMonth()->subMonths(23);

        /* ── 1. الولاية الشمالية ومحلياتها ─────────────────────────────── */
        $state = Region::create([
            'name' => NorthernState::STATE_NAME, 'code' => NorthernState::STATE_CODE,
            'type' => 'state', 'latitude' => 19.1667, 'longitude' => 30.4778, 'is_active' => true,
        ]);

        $localitySpecs = [
            ['دنقلا',   'NS-DNG', 19.1667, 30.4778, 0.22],
            ['مروي',    'NS-MRW', 18.4333, 31.8333, 0.20],
            ['الدبة',   'NS-DAB', 19.1833, 30.4733, 0.16],
            ['تنقاسي',  'NS-TNQ', 18.9333, 30.4667, 0.16],
            ['العباسية','NS-ABS', 19.5333, 30.5167, 0.14],
            ['القولد',  'NS-QOL', 18.3833, 31.1833, 0.12],
        ];
        $localities = [];
        foreach ($localitySpecs as $spec) {
            $localities[] = Region::create([
                'name' => $spec[0], 'code' => $spec[1], 'type' => 'locality',
                'parent_id' => $state->id, 'latitude' => $spec[2], 'longitude' => $spec[3], 'is_active' => true,
            ]);
        }

        /* ── 2. المستخدمون والأدوار ────────────────────────────────────── */
        $roleId = fn(string $slug) => Role::where('slug', $slug)->first()->id;
        $makeUser = function (string $name, string $email, ?string $org, int $regionId, string $slug, string $phone) use ($roleId) {
            $u = User::create([
                'name' => $name, 'email' => $email, 'password' => Hash::make('password'),
                'phone' => $phone, 'status' => 'active', 'region_id' => $regionId, 'organization' => $org,
            ]);
            $u->roles()->sync([$roleId($slug)]);
            return $u;
        };
        $admin       = $makeUser('مدير النظام', 'admin@noura.local', 'إدارة رسالة نورة - الولاية الشمالية', $state->id, 'admin', '0500000001');
        $authority   = $makeUser('م. أحمد الزراعة', 'authority@noura.local', 'وزارة الزراعة - الولاية الشمالية', $state->id, 'authority', '0500000002');
        $farmerUser  = $makeUser('محمد المزارع', 'farmer@noura.local', 'مزرعة النيل - دنقلا', $localities[0]->id, 'farmer', '0500000003');
        $trader      = $makeUser('سالم التاجر', 'trader@noura.local', 'سوق دنقلا المركزي', $localities[0]->id, 'trader', '0500000004');
        $researcher  = $makeUser('د. نورة الباحثة', 'researcher@noura.local', 'مركز أبحاث الأمن الغذائي - دنقلا', $state->id, 'researcher', '0500000005');
        $consumerUser= $makeUser('أمل المستهلكة', 'consumer@noura.local', null, $localities[0]->id, 'consumer', '0500000006');

        $dsManual = DataSource::create(['name' => 'إدخال يدوي', 'type' => 'manual', 'owner' => 'فريق النظام', 'description' => 'بيانات مدخلة مباشرة من المستخدمين', 'is_active' => true]);
        $dsSurvey = DataSource::create(['name' => 'استبيانات المستهلكين', 'type' => 'survey', 'owner' => 'قسم البحوث', 'description' => 'بيانات مجمعة من الاستبيانات', 'is_active' => true]);
        $dsMarket = DataSource::create(['name' => 'تقارير أسواق الولاية الشمالية', 'type' => 'excel', 'owner' => 'إدارة الأسواق', 'description' => 'تقارير أسعار وطلب دورية', 'is_active' => true]);

        /* ── 3. المحاصيل والمواسم ───────────────────────────────────────── */
        $catGrains = CropCategory::create(['name' => 'الحبوب', 'slug' => 'grains', 'description' => 'محاصيل الحبوب الأساسية']);
        $catVeg    = CropCategory::create(['name' => 'الخضروات', 'slug' => 'vegetables', 'description' => 'محاصيل الخضروات']);
        $catFruits = CropCategory::create(['name' => 'الفواكه', 'slug' => 'fruits', 'description' => 'محاصيل الفواكه والتمور']);

        $cropSpecs = [
            // [التصنيف، الاسم، الإنجليزية، الصنف، الوحدة، الصلاحية، سعر الجملة، سعر التجزئة، الطلب الأساسي، شهر الذروة، سعة التذبذب الموسمي]
            [$catGrains, 'القمح',   'Wheat',  'محلي',  'طن',  365, 1200, 1400, 45,    2, 0.32],
            [$catGrains, 'الذرة',   'Sorghum','فتريته','طن',  300,  900, 1100, 38,    8, 0.35],
            [$catVeg,    'الطماطم', 'Tomato', 'بلدي',  'كجم',  10,   18,   26, 18000, 3, 0.28],
            [$catVeg,    'البصل',   'Onion',  'أحمر',  'كجم',  90,   12,   18, 14000, 3, 0.25],
            [$catFruits, 'المانجو', 'Mango',  'كنار',  'كجم',  14,   35,   50, 9500,  8, 0.38],
            [$catFruits, 'التمر',   'Dates',  'بربنتي','كجم', 365,   45,   65, 12000,11, 0.42],
        ];
        $crops = [];
        foreach ($cropSpecs as $s) {
            $crops[] = Crop::create([
                'crop_category_id' => $s[0]->id, 'name' => $s[1], 'name_en' => $s[2],
                'variety' => $s[3], 'unit' => $s[4], 'shelf_life_days' => $s[5], 'is_active' => true,
            ]);
        }

        $seasons = [];
        foreach ([$now->year - 2, $now->year - 1, $now->year, $now->year + 1] as $year) {
            $seasons[] = AgriculturalSeason::create([
                'name' => 'الموسم الشتوي', 'year_label' => (string) $year,
                'start_date' => "$year-01-01", 'end_date' => "$year-03-31", 'is_active' => false,
            ]);
            $seasons[] = AgriculturalSeason::create([
                'name' => 'الموسم الصيفي', 'year_label' => (string) $year,
                'start_date' => "$year-06-01", 'end_date' => "$year-10-31", 'is_active' => false,
            ]);
        }
        foreach ($seasons as $season) {
            if ($now->between(Carbon::parse($season->start_date), Carbon::parse($season->end_date))) {
                $season->update(['is_active' => true]);
            }
        }

        /* ── 4. أسواق الولاية الشمالية ──────────────────────────────────── */
        $marketSpecs = [
            ['سوق دنقلا',    'MKT-DNG', 0, 'wholesale', 'عبدالله علي',   '0912000001', 1.06],
            ['سوق مروي',     'MKT-MRW', 1, 'wholesale', 'حسن عمر',       '0912000002', 1.03],
            ['سوق الدبة',    'MKT-DAB', 2, 'mixed',     'إبراهيم موسى',  '0912000003', 1.00],
            ['سوق تنقاسي',   'MKT-TNQ', 3, 'mixed',     'خالد أحمد',     '0912000004', 0.98],
            ['سوق العباسية', 'MKT-ABS', 4, 'retail',    'فاطمة حسن',     '0912000005', 0.96],
            ['سوق القولد',   'MKT-QOL', 5, 'retail',    'عثمان سعيد',    '0912000006', 0.95],
        ];
        $markets = [];
        foreach ($marketSpecs as $ms) {
            $markets[] = Market::create([
                'name' => $ms[0], 'code' => $ms[1], 'region_id' => $localities[$ms[2]]->id,
                'location' => $localities[$ms[2]]->name, 'type' => $ms[3],
                'manager_name' => $ms[4], 'contact_phone' => $ms[5], 'is_active' => true,
            ]);
        }

        /* ── 5. المزارعون والمزارع ──────────────────────────────────────── */
        $farmerNames = ['محمد المزارع', 'عثمان إبراهيم', 'فاطمة عبد الرحمن', 'حسن علي', 'آمنة حمد', 'إبراهيم موسى'];
        $farmerModels = [];
        foreach ($localities as $li => $loc) {
            $farmerModels[] = Farmer::create([
                'user_id' => $li === 0 ? $farmerUser->id : null,
                'region_id' => $loc->id, 'national_id' => 'SD-' . (10001 + $li),
                'full_name' => $farmerNames[$li], 'phone' => '091300000' . ($li + 1),
                'gender' => in_array($li, [2, 4], true) ? 'female' : 'male',
                'experience_years' => 8 + ($li * 2), 'status' => 'active', 'address' => $loc->name,
            ]);
        }

        $farmNames = ['مزرعة النيل - دنقلا', 'مزرعة مروي', 'مزرعة الدبة', 'مزرعة تنقاسي', 'مزرعة العباسية', 'مزرعة القولد'];
        $farms = [];
        foreach ($localities as $li => $loc) {
            $farms[] = Farm::create([
                'farmer_id' => $farmerModels[$li]->id,
                'region_id' => $loc->id, 'name' => $farmNames[$li],
                'location' => $loc->name . ' - الولاية الشمالية',
                'total_area' => 30 + ($li * 6), 'cultivated_area' => 24 + ($li * 5),
                'soil_type' => $li % 2 === 0 ? 'طميية' : 'رملية طينية',
                'irrigation_type' => $li % 3 === 0 ? 'ري نهري' : 'ري مضخات',
                'status' => 'active',
            ]);
        }

        /* ── 6. توليد سلاسل 24 شهراً من الطلب/العرض/الأسعار/الطقس ────────── */
        $months = [];
        for ($i = 0; $i < 24; $i++) {
            $months[] = $start->copy()->addMonths($i);
        }

        $seasonal = function (int $cropIdx, int $month) use ($cropSpecs): float {
            return 1 + $cropSpecs[$cropIdx][10] * cos(2 * M_PI * ($month - $cropSpecs[$cropIdx][9]) / 12);
        };
        $climate = function (int $month, int $i, int $locIdx): array {
            // مناخ الولاية الشمالية: صيف شديد الحرارة، أمطار شبه معدومة مع زيادة صيفية خفيفة في الجنوب
            $trend = 0.06 * ($i / 12.0); // ارتفاع تدريجي في الحرارة (أثر تغير المناخ)
            $temp = 27 + 12 * cos(2 * M_PI * ($month - 6) / 12) + $trend + ($locIdx * 0.15);
            $rainBase = in_array($month, [7, 8, 9], true) ? (1.5 + $locIdx * 1.1) : 0.0;
            $variation = in_array($month, [7, 8, 9], true) ? (1 + 0.35 * sin($i * 0.6 + $locIdx)) : 1.0;
            $rain = round(max(0, $rainBase * $variation), 2);
            $humidity = round(20 + 9 * sin(2 * M_PI * ($month - 2) / 12) + ($month >= 7 && $month <= 9 ? 6 : 0), 1);
            return ['temp' => round($temp, 2), 'rain' => $rain, 'humidity' => $humidity];
        };

        $weatherRows = [];
        foreach ($months as $i => $dt) {
            foreach ($localities as $li => $loc) {
                $c = $climate($dt->month, $i, $li);
                $weatherRows[] = [
                    'region_id' => $loc->id, 'record_date' => $dt->copy()->startOfMonth()->toDateString(),
                    'temperature_avg' => $c['temp'], 'temperature_min' => round($c['temp'] - 7, 2),
                    'temperature_max' => round($c['temp'] + 7, 2), 'rainfall_mm' => $c['rain'],
                    'humidity_percent' => $c['humidity'],
                    'condition' => $c['rain'] > 0 ? 'أمطار خفيفة' : ($c['temp'] >= 36 ? 'حار جداً' : ($c['temp'] >= 31 ? 'حار' : 'معتدل')),
                    'source' => 'محطة ' . $loc->name, 'data_source_id' => $dsManual->id,
                ];
            }
        }
        foreach (array_chunk($weatherRows, 100) as $chunk) WeatherRecord::insert($chunk);

        $priceRows = [];
        $demandRows = [];
        $salesRows = [];
        $inventoryRows = [];
        $demandByIndex = []; // لحساب تأثير العام السابق بشكل صريح

        foreach ($months as $i => $dt) {
            $monthEnd = $dt->copy()->endOfMonth()->toDateString();
            $monthStart = $dt->copy()->startOfMonth()->toDateString();
            $avgClimate = $climate($dt->month, $i, 2);
            $demandByIndex[$i] = [];

            foreach ($cropSpecs as $ci => $spec) {
                $unit = $spec[4];
                $seasonFactor = $seasonal($ci, $dt->month);
                $yoyShare = 0.0;
                $gapPrev = 0.0;
                if ($i >= 12 && isset($demandByIndex[$i - 12][$ci])) {
                    $yoyShare = $demandByIndex[$i - 12][$ci]['demand'] / max($spec[8], 1);
                    $gapPrev = $demandByIndex[$i - 12][$ci]['gap'];
                }

                foreach ($marketSpecs as $mi => $ms) {
                    $premium = $ms[6];
                    $share = $localitySpecs[$mi][4];
                    $weatherEffect = 1 + 0.004 * ($avgClimate['rain'] - 2) - 0.007 * ($avgClimate['temp'] - 30);
                    $priceSeason = 1 - 0.10 * ($seasonFactor - 1); // وفرة الموسم تخفض السعر
                    $inflation = 1 + 0.010 * $i;
                    $priceNoise = 0.98 + 0.035 * sin($i * 0.7 + $ci * 1.3 + $mi);
                    $wholesale = round($spec[6] * $inflation * $priceSeason * $premium * $priceNoise * $weatherEffect, 2);
                    $retail = round($spec[7] * $inflation * $priceSeason * $premium * $priceNoise * $weatherEffect, 2);
                    $prevRetail = $i > 0
                        ? round($spec[7] * (1 + 0.010 * ($i - 1)) * $priceSeason * $premium * (0.98 + 0.035 * sin(($i - 1) * 0.7 + $ci * 1.3 + $mi)), 2)
                        : $retail;
                    $change = $prevRetail > 0 ? round((($retail - $prevRetail) / $prevRetail) * 100, 2) : 0;

                    $priceRows[] = [
                        'market_id' => $markets[$mi]->id, 'crop_id' => $crops[$ci]->id,
                        'price_date' => $monthEnd, 'wholesale_price' => $wholesale, 'retail_price' => $retail,
                        'min_price' => round($wholesale * 0.94, 2), 'max_price' => round($retail * 1.06, 2),
                        'currency' => 'SDG', 'unit' => $unit,
                        'price_trend' => $change > 1 ? 'up' : ($change < -1 ? 'down' : 'stable'),
                        'change_percent' => $change, 'recorded_by' => $trader->id, 'data_source_id' => $dsMarket->id,
                    ];

                    // الطلب: مزيج من حركة العام السابق + الموسم + المرونة السعرية + أثر المناخ
                    $baseline = $spec[8] * $share * $seasonFactor * (1 + 0.005 * $i) * $weatherEffect;
                    $priceElasticity = 1 - 0.25 * (($retail / max($spec[7], 1)) - 1);
                    $prevYearSignal = $yoyShare > 0 ? $yoyShare : ($baseline / max($spec[8], 1));
                    $marketDemand = 0.52 * ($prevYearSignal * $spec[8] * $share * (1 + 0.012 * $i))
                        + 0.48 * $baseline * $priceElasticity
                        + 0.02 * $gapPrev;
                    $marketDemand = round(max($spec[8] * $share * 0.25, $marketDemand), 2);

                    $supplyRatio = 0.88 + 0.14 * $seasonFactor + 0.05 * sin($i * 0.5 + $ci);
                    $marketSupply = round(max(0, $marketDemand * max(0.72, min(1.18, $supplyRatio))), 2);
                    $level = $marketDemand > $marketSupply * 1.30 ? 'critical'
                        : ($marketDemand > $marketSupply * 1.10 ? 'high'
                        : ($marketDemand < $marketSupply * 0.90 ? 'low' : 'medium'));

                    $demandRows[] = [
                        'crop_id' => $crops[$ci]->id, 'market_id' => $markets[$mi]->id,
                        'region_id' => $localities[$mi]->id, 'period_start' => $monthStart, 'period_end' => $monthEnd,
                        'demand_quantity' => $marketDemand, 'supplied_quantity' => $marketSupply,
                        'unit' => $unit, 'demand_level' => $level, 'source_type' => 'market',
                        'data_source_id' => $dsMarket->id,
                    ];

                    $sold = round($marketDemand * (0.78 + 0.06 * sin($i + $ci + $mi)), 2);
                    $salesRows[] = [
                        'crop_id' => $crops[$ci]->id, 'market_id' => $markets[$mi]->id,
                        'farm_id' => $farms[$mi]->id, 'seller_id' => $mi === 0 ? $farmerUser->id : $trader->id,
                        'sale_type' => $ms[3] === 'retail' ? 'retail' : 'wholesale',
                        'sale_date' => $dt->copy()->addDays(10)->toDateString(),
                        'quantity' => $sold, 'unit' => $unit, 'unit_price' => $retail,
                        'total_price' => round($sold * $retail, 2), 'currency' => 'SDG',
                        'status' => 'completed', 'notes' => 'مبيعات سوق ' . $localities[$mi]->name,
                    ];

                    if ($mi % 3 === $i % 3) {
                        $inventoryRows[] = [
                            'farm_id' => $farms[$mi]->id, 'crop_id' => $crops[$ci]->id,
                            'quantity' => round($marketSupply * 0.14, 2), 'reserved_quantity' => round($marketSupply * 0.03, 2),
                            'unit' => $unit, 'storage_location' => 'مخزن ' . $localities[$mi]->name,
                            'last_updated_date' => $monthEnd, 'status' => 'available', 'updated_by' => $farmerUser->id,
                        ];
                    }
                }

                $totalDemand = array_sum(array_column(array_slice($demandRows, -count($marketSpecs)), 'demand_quantity'));
                $totalSupply = array_sum(array_column(array_slice($demandRows, -count($marketSpecs)), 'supplied_quantity'));
                $demandByIndex[$i][$ci] = ['demand' => $totalDemand, 'gap' => $totalDemand - $totalSupply];
            }
        }

        foreach (array_chunk($priceRows, 120) as $chunk) MarketPrice::insert($chunk);
        foreach (array_chunk($demandRows, 120) as $chunk) DemandRecord::insert($chunk);
        foreach (array_chunk($salesRows, 120) as $chunk) SalesRecord::insert($chunk);
        foreach (array_chunk($inventoryRows, 120) as $chunk) InventoryRecord::insert($chunk);

        /* ── 7. سجلات الإنتاج المرتبطة بالموسم الزراعي ──────────────────── */
        $winterSeasons = $seasons;
        $productionRows = [];
        foreach ($farms as $fi => $farm) {
            foreach ($cropSpecs as $ci => $spec) {
                $isWinterCrop = $spec[9] === 2 || $spec[9] === 3;
                foreach ([$now->year - 1, $now->year] as $year) {
                    $matching = null;
                    foreach ($winterSeasons as $season) {
                        if ($season->year_label === (string) $year && str_contains($season->name, $isWinterCrop ? 'شتوي' : 'صيفي')) {
                            $matching = $season;
                            break;
                        }
                    }
                    if (!$matching) continue;
                    $harvestMonth = $isWinterCrop ? 2 : 8;
                    $harvestDate = Carbon::create($year, $harvestMonth, 15)->toDateString();
                    $plantingDate = $isWinterCrop
                        ? Carbon::create($year - 1, 12, 1)->toDateString()
                        : Carbon::create($year, 6, 1)->toDateString();
                    $expected = round($spec[8] * $localitySpecs[$fi][4] * (1.1 + $seasonal($ci, $harvestMonth) * 0.2), 2);
                    $actual = $harvestDate <= $now->toDateString() ? round($expected * (0.92 + 0.02 * (($fi + $ci) % 5)), 2) : null;
                    $productionRows[] = [
                        'farm_id' => $farm->id, 'crop_id' => $crops[$ci]->id, 'season_id' => $matching->id,
                        'planting_date' => $plantingDate,
                        'harvest_date' => $harvestDate,
                        'planted_area' => 4 + ($ci % 4), 'expected_quantity' => $expected, 'actual_quantity' => $actual,
                        'unit' => $spec[4], 'estimated_cost' => round($expected * $spec[6] * 0.25, 2),
                        'quality_grade' => ($ci % 3 === 0) ? 'A' : 'B',
                        'status' => $actual !== null ? 'harvested' : 'planted',
                        'created_by' => $authority->id, 'data_source_id' => $dsManual->id,
                    ];
                }
            }
        }
        foreach (array_chunk($productionRows, 100) as $chunk) ProductionRecord::insert($chunk);

        /* ── 8. المستهلكون والاستبيان ───────────────────────────────────── */
        $cProfile = ConsumerProfile::create([
            'user_id' => $consumerUser->id, 'region_id' => $localities[0]->id, 'full_name' => 'أمل المستهلكة',
            'phone' => '0500000006', 'gender' => 'female', 'age_group' => '25-34',
            'average_monthly_spend' => 180000, 'household_size' => '5',
        ]);
        $c2 = ConsumerProfile::create([
            'region_id' => $localities[1]->id, 'full_name' => 'حسن عبدالله',
            'phone' => '0914000002', 'gender' => 'male', 'age_group' => '35-44',
            'average_monthly_spend' => 150000, 'household_size' => '7',
        ]);
        $c3 = ConsumerProfile::create([
            'region_id' => $localities[3]->id, 'full_name' => 'زينب أحمد',
            'phone' => '0914000003', 'gender' => 'female', 'age_group' => '45-54',
            'average_monthly_spend' => 165000, 'household_size' => '6',
        ]);
        foreach ([
            [$cProfile->id, 2, 5, 30, 'weekly'], [$cProfile->id, 3, 4, 20, 'weekly'],
            [$cProfile->id, 0, 5, 50, 'monthly'], [$cProfile->id, 5, 5, 10, 'weekly'],
            [$c2->id, 1, 5, 60, 'monthly'], [$c2->id, 2, 3, 15, 'weekly'],
            [$c3->id, 4, 4, 10, 'weekly'], [$c3->id, 5, 5, 12, 'monthly'],
        ] as $pref) {
            ConsumerPreference::create([
                'consumer_profile_id' => $pref[0], 'crop_id' => $crops[$pref[1]]->id,
                'preference_score' => $pref[2], 'preferred_quantity' => $pref[3],
                'unit' => 'كجم', 'purchase_frequency' => $pref[4], 'reason' => 'جودة وسعر مناسب',
            ]);
        }

        $survey = ConsumerSurvey::create([
            'title' => 'استبيان تفضيلات المستهلكين في الولاية الشمالية',
            'description' => 'قياس احتياجات المستهلكين وتفضيلاتهم الشرائية بمحليات الولاية الشمالية',
            'target_region_id' => $state->id, 'start_date' => $now->copy()->subMonths(2)->toDateString(),
            'end_date' => $now->copy()->addMonth()->toDateString(), 'status' => 'active', 'created_by' => $researcher->id,
        ]);
        $q1 = SurveyQuestion::create(['survey_id' => $survey->id, 'question_text' => 'ما المحصول الذي تشتريه بشكل أكبر؟', 'type' => 'single_choice', 'options' => ['القمح', 'الذرة', 'الطماطم', 'البصل', 'المانجو', 'التمر'], 'is_required' => true, 'order' => 1]);
        $q2 = SurveyQuestion::create(['survey_id' => $survey->id, 'question_text' => 'ما مدى رضاك عن أسعار الخضروات في أسواق الولاية الشمالية؟', 'type' => 'scale', 'options' => ['1', '2', '3', '4', '5'], 'is_required' => true, 'order' => 2]);
        $q3 = SurveyQuestion::create(['survey_id' => $survey->id, 'question_text' => 'كم كيلوغراماً من التمر تستهلك أسرتك أسبوعياً؟', 'type' => 'number', 'options' => null, 'is_required' => false, 'order' => 3]);
        foreach ([
            [$q1->id, $cProfile->id, $consumerUser->id, 'التمر', null],
            [$q2->id, $cProfile->id, $consumerUser->id, null, 3],
            [$q3->id, $cProfile->id, $consumerUser->id, null, 8],
            [$q1->id, $c2->id, null, 'القمح', null],
            [$q2->id, $c2->id, null, null, 2],
            [$q1->id, $c3->id, null, 'الطماطم', null],
        ] as $resp) {
            SurveyResponse::create([
                'survey_id' => $survey->id, 'question_id' => $resp[0], 'consumer_profile_id' => $resp[1],
                'user_id' => $resp[2], 'answer_text' => $resp[3], 'answer_number' => $resp[4],
            ]);
        }

        /* ── 9. تنبؤ أولي مُشغَّل فعلياً بالخوارزمية الجديدة ──────────────── */
        $forecast = Forecast::create([
            'crop_id' => $crops[2]->id, 'region_id' => null, 'market_id' => null,
            'model_type' => 'multifactor_ridge',
            'period_start' => $start->toDateString(), 'period_end' => $now->toDateString(),
            'horizon_days' => 90, 'status' => 'pending', 'created_by' => $researcher->id,
        ]);
        (new MultiFactorForecaster())->generate($forecast);

        /* ── 10. التوصيات والإشعارات والإعدادات ─────────────────────────── */
        Recommendation::create([
            'crop_id' => $crops[5]->id, 'target_role' => 'farmer', 'type' => 'crop',
            'title' => 'فرصة زراعة: التمر في تنقاسي ومروي',
            'message' => 'يُظهر تحليل المواسم السابقة ارتفاع الطلب على التمر قبل موسم الحصاد مع فجوة عرض محدودة. يُوصى بتوسيع المساحات مع تأمين الري.',
            'evidence' => ['dominant_market' => 'سوق دنقلا', 'season_peak' => 'نوفمبر', 'gap_prev_year' => 1650],
            'priority' => 'high', 'status' => 'new',
        ]);
        Recommendation::create([
            'crop_id' => $crops[4]->id, 'market_id' => $markets[0]->id, 'target_role' => 'trader', 'type' => 'market',
            'title' => 'أفضل سوق لبيع المانجو: سوق دنقلا',
            'message' => 'سوق دنقلا يسجل متوسط سعر أعلى للمانجو مقارنة بأسواق مروي والدبة وتنقاسي خلال آخر 30 يوماً.',
            'evidence' => ['best_market' => 'سوق دنقلا', 'other_market' => 'سوق القولد'],
            'priority' => 'medium', 'status' => 'new',
        ]);
        Recommendation::create([
            'crop_id' => $crops[1]->id, 'target_role' => 'authority', 'type' => 'alert',
            'title' => 'تنبيه فائض موسمي: الذرة',
            'message' => 'المعروض من الذرة يتجاوز الطلب المسجل في بعض محليات الولاية الشمالية. يُوصى بتنسيق التخزين أو التوجيه نحو أسواق الدبة والعباسية.',
            'evidence' => ['scope' => 'الولاية الشمالية', 'crop' => 'الذرة'],
            'priority' => 'medium', 'status' => 'new',
        ]);

        foreach ([$admin, $farmerUser, $trader, $researcher] as $u) {
            Notification::create([
                'user_id' => $u->id, 'title' => 'مرحباً بك في رسالة نورة',
                'message' => 'تم تخصيص النظام للولاية الشمالية وتشغيل محرك التنبؤ متعدد العوامل على بيانات 24 شهراً.',
                'type' => 'info', 'link' => '/dashboard',
            ]);
        }
        Notification::create([
            'user_id' => $admin->id, 'title' => 'تنبيه جودة البيانات',
            'message' => 'بعض سجلات الإنتاج تفتقد قيم الكمية الفعلية للموسم الحالي. يرجى المراجعة.',
            'type' => 'warning', 'link' => '/data-quality',
        ]);

        foreach ([
            ['key' => 'app_name', 'value' => 'رسالة نورة', 'type' => 'string', 'group' => 'general', 'description' => 'اسم النظام'],
            ['key' => 'scope_state', 'value' => NorthernState::STATE_NAME, 'type' => 'string', 'group' => 'general', 'description' => 'النطاق الجغرافي الحصري للنظام'],
            ['key' => 'default_currency', 'value' => 'SDG', 'type' => 'string', 'group' => 'general', 'description' => 'العملة الافتراضية'],
            ['key' => 'forecast_default_horizon', 'value' => '90', 'type' => 'number', 'group' => 'forecast', 'description' => 'أفق التنبؤ الافتراضي بالأيام'],
            ['key' => 'forecast_algorithm', 'value' => 'multifactor_ridge', 'type' => 'string', 'group' => 'forecast', 'description' => 'خوارزمية التنبؤ متعددة العوامل'],
        ] as $setting) {
            SystemSetting::create($setting);
        }

        $priceCount = DB::table('market_prices')->count();
        $demandCount = DB::table('demand_records')->count();
        $prodCount = DB::table('production_records')->count();
        DataQualityReport::create([
            'entity_type' => 'market_prices', 'total_records' => $priceCount,
            'complete_records' => $priceCount, 'missing_values' => 0, 'duplicate_records' => 0,
            'completeness_percent' => 100, 'issues' => [], 'status' => 'good',
            'generated_by' => $admin->id, 'generated_at' => $now,
        ]);
        DataQualityReport::create([
            'entity_type' => 'production_records', 'total_records' => $prodCount,
            'complete_records' => $prodCount - 12, 'missing_values' => 12, 'duplicate_records' => 0,
            'completeness_percent' => round((($prodCount - 12) / max($prodCount, 1)) * 100, 2),
            'issues' => ['قيم مفقودة: 12 (كمية فعلية للموسم الحالي)'], 'status' => 'good',
            'generated_by' => $admin->id, 'generated_at' => $now,
        ]);
        DataQualityReport::create([
            'entity_type' => 'demand_records', 'total_records' => $demandCount,
            'complete_records' => $demandCount, 'missing_values' => 0, 'duplicate_records' => 0,
            'completeness_percent' => 100, 'issues' => [], 'status' => 'good',
            'generated_by' => $admin->id, 'generated_at' => $now,
        ]);
    }
}
