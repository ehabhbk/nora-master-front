<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Role;
use App\Models\Permission;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            ['name'=>'مدير النظام','slug'=>'admin','description'=>'صلاحية كاملة على النظام'],
            ['name'=>'جهة زراعية','slug'=>'authority','description'=>'إدارة البيانات الزراعية ومراقبة الأسواق'],
            ['name'=>'مزارع','slug'=>'farmer','description'=>'إدارة المزرعة والمحاصيل والإنتاج'],
            ['name'=>'تاجر','slug'=>'trader','description'=>'إدارة الأسعار والمبيعات'],
            ['name'=>'باحث','slug'=>'researcher','description'=>'الاطلاع على البيانات والتقارير والتحليلات'],
            ['name'=>'مستهلك','slug'=>'consumer','description'=>'المشاركة في الاستبيانات وتسجيل التفضيلات'],
        ];
        foreach ($roles as $r) Role::updateOrCreate(['slug'=>$r['slug']], $r);

        $perms = [
            ['name'=>'إدارة المستخدمين','slug'=>'manage-users','group'=>'admin'],
            ['name'=>'إدارة الإعدادات','slug'=>'manage-settings','group'=>'admin'],
            ['name'=>'إدارة البيانات الزراعية','slug'=>'manage-agriculture','group'=>'agriculture'],
            ['name'=>'إدارة الأسواق والأسعار','slug'=>'manage-markets','group'=>'markets'],
            ['name'=>'عرض التقارير','slug'=>'view-reports','group'=>'reports'],
            ['name'=>'إدارة التنبؤات','slug'=>'manage-forecasts','group'=>'forecast'],
        ];
        foreach ($perms as $p) Permission::updateOrCreate(['slug'=>$p['slug']], $p);

        $admin = Role::where('slug','admin')->first();
        $admin->permissions()->sync(Permission::pluck('id'));
    }
}
