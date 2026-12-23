<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;
use App\Models\{User,Role,Region,Market,CropCategory,Crop,AgriculturalSeason,Farmer,Farm,ProductionRecord,InventoryRecord,MarketPrice,SalesRecord,DemandRecord,ConsumerProfile,ConsumerPreference,ConsumerSurvey,SurveyQuestion,SurveyResponse,WeatherRecord,Forecast,ForecastResult,Recommendation,Notification,DataSource,DataQualityReport,SystemSetting};

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $states = [
            ['name'=>'الخرطوم','code'=>'KH','type'=>'state'],
            ['name'=>'الجزيرة','code'=>'GZ','type'=>'state'],
            ['name'=>'نهر النيل','code'=>'RN','type'=>'state'],
            ['name'=>'كسلا','code'=>'KS','type'=>'state'],
            ['name'=>'شمال دارفور','code'=>'ND','type'=>'state'],
        ];
        $stateModels = [];
        foreach($states as $st){ $stateModels[$st['code']] = Region::create($st); }
        $localities = [
            ['name'=>'أم درمان','code'=>'KH-OMD','type'=>'locality','parent_id'=>$stateModels['KH']->id],
            ['name'=>'بحري','code'=>'KH-BAH','type'=>'locality','parent_id'=>$stateModels['KH']->id],
            ['name'=>'ود مدني','code'=>'GZ-WM','type'=>'locality','parent_id'=>$stateModels['GZ']->id],
            ['name'=>'الحصاحيصا','code'=>'GZ-HAS','type'=>'locality','parent_id'=>$stateModels['GZ']->id],
            ['name'=>'شندي','code'=>'RN-SHN','type'=>'locality','parent_id'=>$stateModels['RN']->id],
        ];
        foreach($localities as $l) Region::create($l);

        $admin = User::create(['name'=>'مدير النظام','email'=>'admin@noura.local','password'=>Hash::make('password'),'phone'=>'0500000001','status'=>'active','region_id'=>$stateModels['KH']->id,'organization'=>'إدارة رسالة نورة']);
        $admin->roles()->sync([Role::where('slug','admin')->first()->id]);
        $authority = User::create(['name'=>'م. أحمد الزراعة','email'=>'authority@noura.local','password'=>Hash::make('password'),'phone'=>'0500000002','status'=>'active','region_id'=>$stateModels['GZ']->id,'organization'=>'وزارة الزراعة - الجزيرة']);
        $authority->roles()->sync([Role::where('slug','authority')->first()->id]);
        $farmerUser = User::create(['name'=>'محمد المزارع','email'=>'farmer@noura.local','password'=>Hash::make('password'),'phone'=>'0500000003','status'=>'active','region_id'=>$stateModels['GZ']->id,'organization'=>'مزرعة الخير']);
        $farmerUser->roles()->sync([Role::where('slug','farmer')->first()->id]);
        $trader = User::create(['name'=>'سالم التاجر','email'=>'trader@noura.local','password'=>Hash::make('password'),'phone'=>'0500000004','status'=>'active','region_id'=>$stateModels['KH']->id,'organization'=>'سوق أم درمان المركزي']);
        $trader->roles()->sync([Role::where('slug','trader')->first()->id]);
        $researcher = User::create(['name'=>'د. نورة الباحثة','email'=>'researcher@noura.local','password'=>Hash::make('password'),'phone'=>'0500000005','status'=>'active','region_id'=>$stateModels['KH']->id,'organization'=>'مركز أبحاث الأمن الغذائي']);
        $researcher->roles()->sync([Role::where('slug','researcher')->first()->id]);
        $consumerUser = User::create(['name'=>'أمل المستهلكة','email'=>'consumer@noura.local','password'=>Hash::make('password'),'phone'=>'0500000006','status'=>'active','region_id'=>$stateModels['KH']->id]);
        $consumerUser->roles()->sync([Role::where('slug','consumer')->first()->id]);

        $dsManual = DataSource::create(['name'=>'إدخال يدوي','type'=>'manual','owner'=>'فريق النظام','description'=>'بيانات مدخلة مباشرة من المستخدمين','is_active'=>true]);
        $dsSurvey = DataSource::create(['name'=>'استبيانات المستهلكين','type'=>'survey','owner'=>'قسم البحوث','description'=>'بيانات مجمعة من الاستبيانات','is_active'=>true]);
        $dsMarket = DataSource::create(['name'=>'تقارير الأسواق','type'=>'excel','owner'=>'إدارة الأسواق','description'=>'تقارير أسعار دورية','is_active'=>true]);

        $catGrains = CropCategory::create(['name'=>'الحبوب','slug'=>'grains','description'=>'محاصيل الحبوب الأساسية']);
        $catVeg = CropCategory::create(['name'=>'الخضروات','slug'=>'vegetables','description'=>'محاصيل الخضروات']);
        $catFruits = CropCategory::create(['name'=>'الفواكه','slug'=>'fruits','description'=>'محاصيل الفواكه']);
        $catOil = CropCategory::create(['name'=>'محاصيل زيتية','slug'=>'oilseeds','description'=>'محاصيل إنتاج الزيوت']);

        $crops = [
            Crop::create(['crop_category_id'=>$catGrains->id,'name'=>'القمح','name_en'=>'Wheat','variety'=>'محلي','unit'=>'طن','shelf_life_days'=>365,'is_active'=>true]),
            Crop::create(['crop_category_id'=>$catGrains->id,'name'=>'الذرة','name_en'=>'Sorghum','variety'=>'فتريته','unit'=>'طن','shelf_life_days'=>300,'is_active'=>true]),
            Crop::create(['crop_category_id'=>$catVeg->id,'name'=>'الطماطم','name_en'=>'Tomato','variety'=>'بلدي','unit'=>'كجم','shelf_life_days'=>10,'is_active'=>true]),
            Crop::create(['crop_category_id'=>$catVeg->id,'name'=>'البصل','name_en'=>'Onion','variety'=>'أحمر','unit'=>'كجم','shelf_life_days'=>90,'is_active'=>true]),
            Crop::create(['crop_category_id'=>$catFruits->id,'name'=>'المانجو','name_en'=>'Mango','variety'=>'كنار','unit'=>'كجم','shelf_life_days'=>14,'is_active'=>true]),
            Crop::create(['crop_category_id'=>$catOil->id,'name'=>'السمسم','name_en'=>'Sesame','variety'=>'أبيض','unit'=>'طن','shelf_life_days'=>365,'is_active'=>true]),
        ];

        $season1 = AgriculturalSeason::create(['name'=>'الموسم الصيفي','year_label'=>'2025','start_date'=>'2025-06-01','end_date'=>'2025-10-31','is_active'=>false]);
        $season2 = AgriculturalSeason::create(['name'=>'الموسم الشتوي','year_label'=>'2025-2026','start_date'=>'2025-11-01','end_date'=>'2026-03-31','is_active'=>true]);
        $season3 = AgriculturalSeason::create(['name'=>'الموسم الصيفي','year_label'=>'2026','start_date'=>'2026-06-01','end_date'=>'2026-10-31','is_active'=>true]);

        $markets = [
            Market::create(['name'=>'سوق أم درمان المركزي','code'=>'MKT-OMD','region_id'=>$stateModels['KH']->id,'location'=>'أم درمان','type'=>'wholesale','manager_name'=>'عبدالله علي','contact_phone'=>'0912000001','is_active'=>true]),
            Market::create(['name'=>'سوق بحري للخضار','code'=>'MKT-BAH','region_id'=>$stateModels['KH']->id,'location'=>'بحري','type'=>'retail','manager_name'=>'حسن عمر','contact_phone'=>'0912000002','is_active'=>true]),
            Market::create(['name'=>'سوق ود مدني','code'=>'MKT-WM','region_id'=>$stateModels['GZ']->id,'location'=>'ود مدني','type'=>'mixed','manager_name'=>'إبراهيم موسى','contact_phone'=>'0912000003','is_active'=>true]),
            Market::create(['name'=>'سوق شندي','code'=>'MKT-SHN','region_id'=>$stateModels['RN']->id,'location'=>'شندي','type'=>'mixed','manager_name'=>'خالد أحمد','contact_phone'=>'0912000004','is_active'=>true]),
        ];

        $farmer = Farmer::create(['user_id'=>$farmerUser->id,'region_id'=>$stateModels['GZ']->id,'national_id'=>'SD-10001','full_name'=>'محمد المزارع','phone'=>'0500000003','gender'=>'male','experience_years'=>12,'status'=>'active','address'=>'ود مدني']);
        $farmer2 = Farmer::create(['region_id'=>$stateModels['RN']->id,'national_id'=>'SD-10002','full_name'=>'عثمان إبراهيم','phone'=>'0913000002','gender'=>'male','experience_years'=>20,'status'=>'active','address'=>'شندي']);
        $farmer3 = Farmer::create(['region_id'=>$stateModels['KH']->id,'national_id'=>'SD-10003','full_name'=>'فاطمة عبد الرحمن','phone'=>'0913000003','gender'=>'female','experience_years'=>8,'status'=>'active','address'=>'أم درمان']);

        $farm1 = Farm::create(['farmer_id'=>$farmer->id,'region_id'=>$stateModels['GZ']->id,'name'=>'مزرعة الخير','location'=>'ود مدني - الجزيرة','total_area'=>50,'cultivated_area'=>42,'soil_type'=>'طينية','irrigation_type'=>'ري نهري','status'=>'active']);
        $farm2 = Farm::create(['farmer_id'=>$farmer2->id,'region_id'=>$stateModels['RN']->id,'name'=>'مزرعة النيل','location'=>'شندي','total_area'=>30,'cultivated_area'=>25,'soil_type'=>'طميية','irrigation_type'=>'ري مضخات','status'=>'active']);
        $farm3 = Farm::create(['farmer_id'=>$farmer3->id,'region_id'=>$stateModels['KH']->id,'name'=>'مزرعة الأمل','location'=>'أم درمان','total_area'=>15,'cultivated_area'=>12,'soil_type'=>'رملية طينية','irrigation_type'=>'ري بالتنقيط','status'=>'active']);

        $prodData = [
            [$farm1->id,$crops[0]->id,$season2->id,'2025-11-10','2026-03-10',20,40,38,'طن',150000,'A','harvested'],
            [$farm1->id,$crops[1]->id,$season1->id,'2025-06-15','2025-10-01',15,25,22,'طن',90000,'B','harvested'],
            [$farm1->id,$crops[5]->id,$season1->id,'2025-06-20','2025-09-20',10,8,7.5,'طن',120000,'A','harvested'],
            [$farm2->id,$crops[2]->id,$season2->id,'2025-11-05','2026-02-15',5,12000,11000,'كجم',35000,'A','harvested'],
            [$farm2->id,$crops[3]->id,$season2->id,'2025-11-20','2026-03-01',4,9000,9500,'كجم',28000,'A','harvested'],
            [$farm3->id,$crops[2]->id,$season3->id,'2026-06-10',null,3,8000,null,'كجم',22000,null,'planted'],
            [$farm3->id,$crops[4]->id,$season1->id,'2025-06-01','2025-09-10',6,15000,14000,'كجم',60000,'A','harvested'],
            [$farm1->id,$crops[0]->id,$season3->id,'2026-06-05',null,18,36,null,'طن',160000,null,'planned'],
        ];
        foreach($prodData as $p){
            ProductionRecord::create(['farm_id'=>$p[0],'crop_id'=>$p[1],'season_id'=>$p[2],'planting_date'=>$p[3],'harvest_date'=>$p[4],'planted_area'=>$p[5],'expected_quantity'=>$p[6],'actual_quantity'=>$p[7],'unit'=>$p[8],'estimated_cost'=>$p[9],'quality_grade'=>$p[10],'status'=>$p[11],'created_by'=>$authority->id,'data_source_id'=>$dsManual->id]);
        }

        InventoryRecord::create(['farm_id'=>$farm1->id,'crop_id'=>$crops[0]->id,'quantity'=>20,'reserved_quantity'=>5,'unit'=>'طن','storage_location'=>'مخزن المزرعة 1','last_updated_date'=>'2026-03-15','status'=>'available','updated_by'=>$farmerUser->id]);
        InventoryRecord::create(['farm_id'=>$farm2->id,'crop_id'=>$crops[2]->id,'quantity'=>2000,'reserved_quantity'=>500,'unit'=>'كجم','storage_location'=>'ثلاجة حفظ','last_updated_date'=>'2026-04-01','status'=>'low','updated_by'=>$admin->id]);
        InventoryRecord::create(['market_id'=>$markets[0]->id,'crop_id'=>$crops[3]->id,'quantity'=>5000,'reserved_quantity'=>0,'unit'=>'كجم','storage_location'=>'سوق أم درمان','last_updated_date'=>'2026-04-10','status'=>'available','updated_by'=>$trader->id]);
        InventoryRecord::create(['farm_id'=>$farm3->id,'crop_id'=>$crops[4]->id,'quantity'=>0,'reserved_quantity'=>0,'unit'=>'كجم','storage_location'=>'مزرعة الأمل','last_updated_date'=>'2026-04-01','status'=>'out_of_stock','updated_by'=>$admin->id]);

        $basePrices = [0=>[1200,1400],1=>[900,1100],2=>[800,1100],3=>[700,950],4=>[1500,2000],5=>[2500,2900]];
        $start = Carbon::now()->subMonths(8)->startOfMonth();
        for($m=0;$m<8;$m++){
            $date = $start->copy()->addMonths($m)->endOfMonth()->toDateString();
            foreach($crops as $idx=>$crop){
                foreach($markets as $mi=>$market){
                    $base = $basePrices[$idx];
                    $factor = 1 + ($m*0.02) + ($mi*0.015) + (($idx%2==0)?0.03:-0.01);
                    $wh = round($base[0]*$factor,2);
                    $rt = round($base[1]*$factor,2);
                    $prevFactor = 1 + (($m-1)*0.02) + ($mi*0.015) + (($idx%2==0)?0.03:-0.01);
                    $prev = round($base[1]*max($prevFactor,0.8),2);
                    $change = $prev>0 ? round((($rt-$prev)/$prev)*100,2) : 0;
                    MarketPrice::create([
                        'market_id'=>$market->id,'crop_id'=>$crop->id,'price_date'=>$date,
                        'wholesale_price'=>$wh,'retail_price'=>$rt,'min_price'=>round($wh*0.95,2),'max_price'=>round($rt*1.05,2),
                        'currency'=>'SDG','unit'=>($crop->unit==='طن'?'طن':'كجم'),
                        'price_trend'=>$change>1?'up':($change<-1?'down':'stable'),
                        'change_percent'=>$change,'recorded_by'=>$trader->id,'data_source_id'=>$dsMarket->id
                    ]);
                }
            }
        }

        $saleDates = ['2025-12-10','2026-01-15','2026-02-10','2026-03-05','2026-04-02'];
        foreach($saleDates as $i=>$sd){
            SalesRecord::create(['crop_id'=>$crops[0]->id,'market_id'=>$markets[0]->id,'farm_id'=>$farm1->id,'seller_id'=>$farmerUser->id,'sale_type'=>'wholesale','sale_date'=>$sd,'quantity'=>3+$i,'unit'=>'طن','unit_price'=>1300+($i*30),'total_price'=>(3+$i)*(1300+($i*30)),'currency'=>'SDG','status'=>'completed','notes'=>'بيع موسمي']);
            SalesRecord::create(['crop_id'=>$crops[2]->id,'market_id'=>$markets[1]->id,'farm_id'=>$farm2->id,'seller_id'=>$trader->id,'sale_type'=>'retail','sale_date'=>$sd,'quantity'=>500+($i*100),'unit'=>'كجم','unit_price'=>12+($i*0.5),'total_price'=>(500+($i*100))*(12+($i*0.5)),'currency'=>'SDG','status'=>'completed']);
            SalesRecord::create(['crop_id'=>$crops[3]->id,'market_id'=>$markets[2]->id,'farm_id'=>$farm2->id,'seller_id'=>$trader->id,'sale_type'=>'wholesale','sale_date'=>$sd,'quantity'=>800+($i*50),'unit'=>'كجم','unit_price'=>8+($i*0.3),'total_price'=>(800+($i*50))*(8+($i*0.3)),'currency'=>'SDG','status'=>'completed']);
        }

        $periods = [['2025-09-01','2025-09-30'],['2025-10-01','2025-10-31'],['2025-11-01','2025-11-30'],['2025-12-01','2025-12-31'],['2026-01-01','2026-01-31'],['2026-02-01','2026-02-28'],['2026-03-01','2026-03-31'],['2026-04-01','2026-04-30']];
        $demandBase = [35,25,18000,15000,12000,6];
        foreach($periods as $pi=>$per){
            foreach($crops as $ci=>$crop){
                $d = round($demandBase[$ci] * (1 + ($pi*0.04) + ($ci==2?0.06:0)),2);
                $s = round($d * (($ci==4 || $ci==1) ? 0.75 : 1.05),2);
                DemandRecord::create(['crop_id'=>$crop->id,'market_id'=>$markets[$pi % count($markets)]->id,'region_id'=>$stateModels[array_keys($stateModels)[$pi % count($stateModels)]]->id,'period_start'=>$per[0],'period_end'=>$per[1],'demand_quantity'=>$d,'supplied_quantity'=>$s,'unit'=>$crop->unit,'demand_level'=>$d>$s*1.15?'high':($d<$s*0.9?'low':'medium'),'source_type'=>'sales','data_source_id'=>$dsMarket->id]);
            }
        }

        $cProfile = ConsumerProfile::create(['user_id'=>$consumerUser->id,'region_id'=>$stateModels['KH']->id,'full_name'=>'أمل المستهلكة','phone'=>'0500000006','gender'=>'female','age_group'=>'25-34','average_monthly_spend'=>250000,'household_size'=>'5']);
        $c2 = ConsumerProfile::create(['region_id'=>$stateModels['GZ']->id,'full_name'=>'حسن عبدالله','phone'=>'0914000002','gender'=>'male','age_group'=>'35-44','average_monthly_spend'=>180000,'household_size'=>'7']);
        foreach([[$cProfile->id,$crops[2]->id,5,30,'weekly'],[$cProfile->id,$crops[3]->id,4,20,'weekly'],[$cProfile->id,$crops[0]->id,5,50,'monthly'],[$cProfile->id,$crops[4]->id,4,10,'weekly'],[$c2->id,$crops[1]->id,5,60,'monthly'],[$c2->id,$crops[2]->id,3,15,'weekly'],[$c2->id,$crops[5]->id,4,10,'monthly']] as $pref){
            ConsumerPreference::create(['consumer_profile_id'=>$pref[0],'crop_id'=>$pref[1],'preference_score'=>$pref[2],'preferred_quantity'=>$pref[3],'unit'=>'كجم','purchase_frequency'=>$pref[4],'reason'=>'جودة وسعر مناسب']);
        }

        $survey = ConsumerSurvey::create(['title'=>'استبيان تفضيلات المستهلكين للمحاصيل','description'=>'قياس احتياجات المستهلكين وتفضيلاتهم الشرائية','target_region_id'=>$stateModels['KH']->id,'start_date'=>'2026-03-01','end_date'=>'2026-04-30','status'=>'active','created_by'=>$researcher->id]);
        $q1 = SurveyQuestion::create(['survey_id'=>$survey->id,'question_text'=>'ما المحصول الذي تشتريه بشكل أكبر؟','type'=>'single_choice','options'=>['القمح','الذرة','الطماطم','البصل','المانجو','السمسم'],'is_required'=>true,'order'=>1]);
        $q2 = SurveyQuestion::create(['survey_id'=>$survey->id,'question_text'=>'ما مدى رضاك عن أسعار الخضروات الحالية؟','type'=>'scale','options'=>['1','2','3','4','5'],'is_required'=>true,'order'=>2]);
        $q3 = SurveyQuestion::create(['survey_id'=>$survey->id,'question_text'=>'كم كيلوغرام طماطم تستهلك أسرتك أسبوعياً؟','type'=>'number','options'=>null,'is_required'=>false,'order'=>3]);
        $q4 = SurveyQuestion::create(['survey_id'=>$survey->id,'question_text'=>'ما سبب اختيارك للمحصول المفضل؟','type'=>'text','options'=>null,'is_required'=>false,'order'=>4]);
        SurveyResponse::create(['survey_id'=>$survey->id,'question_id'=>$q1->id,'consumer_profile_id'=>$cProfile->id,'user_id'=>$consumerUser->id,'answer_text'=>'الطماطم']);
        SurveyResponse::create(['survey_id'=>$survey->id,'question_id'=>$q2->id,'consumer_profile_id'=>$cProfile->id,'user_id'=>$consumerUser->id,'answer_number'=>3]);
        SurveyResponse::create(['survey_id'=>$survey->id,'question_id'=>$q3->id,'consumer_profile_id'=>$cProfile->id,'user_id'=>$consumerUser->id,'answer_number'=>8]);
        SurveyResponse::create(['survey_id'=>$survey->id,'question_id'=>$q4->id,'consumer_profile_id'=>$cProfile->id,'user_id'=>$consumerUser->id,'answer_text'=>'طازجة وسعرها مناسب للعائلة']);
        SurveyResponse::create(['survey_id'=>$survey->id,'question_id'=>$q1->id,'consumer_profile_id'=>$c2->id,'answer_text'=>'القمح']);
        SurveyResponse::create(['survey_id'=>$survey->id,'question_id'=>$q2->id,'consumer_profile_id'=>$c2->id,'answer_number'=>2]);

        foreach([['region_id'=>$stateModels['GZ']->id,'record_date'=>'2026-03-01','temperature_avg'=>32,'temperature_min'=>22,'temperature_max'=>40,'rainfall_mm'=>0,'humidity_percent'=>25,'condition'=>'جاف','source'=>'محطة ود مدني'],['region_id'=>$stateModels['GZ']->id,'record_date'=>'2026-04-01','temperature_avg'=>36,'temperature_min'=>25,'temperature_max'=>43,'rainfall_mm'=>2,'humidity_percent'=>20,'condition'=>'حار','source'=>'محطة ود مدني'],['region_id'=>$stateModels['KH']->id,'record_date'=>'2026-04-01','temperature_avg'=>38,'temperature_min'=>27,'temperature_max'=>44,'rainfall_mm'=>0,'humidity_percent'=>15,'condition'=>'حار جداً','source'=>'محطة الخرطوم']] as $w){
            WeatherRecord::create($w + ['data_source_id'=>$dsManual->id]);
        }

        $forecast = Forecast::create(['crop_id'=>$crops[2]->id,'region_id'=>$stateModels['KH']->id,'market_id'=>$markets[0]->id,'model_type'=>'moving_average','period_start'=>'2025-09-01','period_end'=>'2026-04-30','horizon_days'=>30,'status'=>'completed','input_summary'=>['points'=>8,'source'=>'demand_records+sales_records'],'parameters'=>['horizon_days'=>30,'model'=>'moving_average','historical_points'=>8,'trend'=>'اتجاه الطلب تصاعدي'],'notes'=>'اتجاه الطلب تصاعدي (نتائج تقديرية وليست قيماً حقيقية).','created_by'=>$researcher->id]);
        for($d=1;$d<=10;$d++){
            ForecastResult::create(['forecast_id'=>$forecast->id,'target_date'=>Carbon::now()->addDays($d)->toDateString(),'predicted_demand'=>round(19000 + ($d*180),2),'lower_bound'=>round(17500 + ($d*150),2),'upper_bound'=>round(20500 + ($d*210),2),'confidence_percent'=>round(78 - ($d*0.5),2),'unit'=>'كجم','notes'=>'نتيجة تقديرية']);
        }

        Recommendation::create(['crop_id'=>$crops[2]->id,'target_role'=>'farmer','type'=>'crop','title'=>'فرصة زراعة: الطماطم','message'=>'الطلب على الطماطم أعلى من المعروض خلال الأشهر الأخيرة. يوصى بزيادة المساحة المزروعة مع مراعاة قدرة التخزين.','evidence'=>['demand'=>18000,'supply'=>15000,'gap'=>3000],'priority'=>'high','status'=>'new']);
        Recommendation::create(['crop_id'=>$crops[4]->id,'market_id'=>$markets[0]->id,'target_role'=>'trader','type'=>'market','title'=>'أفضل سوق لبيع المانجو','message'=>'سوق أم درمان المركزي يسجل سعراً أعلى للمانجو مقارنة بالأسواق الأخرى خلال آخر 30 يوماً.','evidence'=>['best_market'=>'سوق أم درمان المركزي','best_price'=>2200,'other_market'=>'سوق ود مدني','other_price'=>1950],'priority'=>'medium','status'=>'new']);
        Recommendation::create(['crop_id'=>$crops[1]->id,'target_role'=>'authority','type'=>'alert','title'=>'تنبيه فائض: الذرة','message'=>'المعروض من الذرة يتجاوز الطلب المسجل. يوصى بتنسيق التخزين أو فتح قنوات تصدير.','evidence'=>['demand'=>25,'supply'=>32,'gap'=>-7],'priority'=>'medium','status'=>'new']);

        foreach([$admin,$farmerUser,$trader,$researcher] as $u){
            Notification::create(['user_id'=>$u->id,'title'=>'مرحباً بك في رسالة نورة','message'=>'تم إعداد النظام بنجاح. يمكنك البدء بإدخال البيانات ومتابعة المؤشرات.','type'=>'info','link'=>'/dashboard']);
        }
        Notification::create(['user_id'=>$admin->id,'title'=>'تنبيه جودة البيانات','message'=>'بعض سجلات الإنتاج تفتقد قيم الكمية الفعلية. يرجى المراجعة.','type'=>'warning','link'=>'/data-quality']);

        foreach([['key'=>'app_name','value'=>'رسالة نورة','type'=>'string','group'=>'general','description'=>'اسم النظام'],['key'=>'default_currency','value'=>'SDG','type'=>'string','group'=>'general','description'=>'العملة الافتراضية'],['key'=>'forecast_default_horizon','value'=>'30','type'=>'number','group'=>'forecast','description'=>'أفق التنبؤ الافتراضي بالأيام']] as $stg){ SystemSetting::create($stg); }

        DataQualityReport::create(['entity_type'=>'market_prices','total_records'=>192,'complete_records'=>188,'missing_values'=>8,'duplicate_records'=>0,'completeness_percent'=>97.92,'issues'=>[],'status'=>'good','generated_by'=>$admin->id,'generated_at'=>now()]);
        DataQualityReport::create(['entity_type'=>'production_records','total_records'=>8,'complete_records'=>6,'missing_values'=>4,'duplicate_records'=>0,'completeness_percent'=>91.67,'issues'=>['قيم مفقودة: 4'],'status'=>'good','generated_by'=>$admin->id,'generated_at'=>now()]);
        DataQualityReport::create(['entity_type'=>'demand_records','total_records'=>48,'complete_records'=>48,'missing_values'=>0,'duplicate_records'=>0,'completeness_percent'=>100,'issues'=>[],'status'=>'good','generated_by'=>$admin->id,'generated_at'=>now()]);
    }
}
