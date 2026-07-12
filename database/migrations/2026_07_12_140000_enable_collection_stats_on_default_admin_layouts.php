<?php

use App\Models\Dashboard;
use App\Support\MobileHomeLayoutDefinition;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * เปิด widget collection_stats บนแดชบอร์ด default/admin ที่เคยถูกบันทึกโดยไม่มีสถิติหน้าแรก
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tb_dashboards') || ! Schema::hasColumn('tb_dashboards', 'mobile_layout_json')) {
            return;
        }

        foreach (Dashboard::query()->whereIn('code', [Dashboard::CODE_DEFAULT, Dashboard::CODE_ADMIN])->get() as $dashboard) {
            $layout = MobileHomeLayoutDefinition::normalize(
                $dashboard->mobile_layout_json,
                $dashboard->code,
            );
            if (! in_array('collection_stats', $layout['widgets'], true)) {
                $layout['widgets'] = $this->insertCollectionStats($layout['widgets']);
                $dashboard->mobile_layout_json = $layout;
                $dashboard->save();
            }
        }

        if (! Schema::hasTable('tb_role_dashboard') || ! Schema::hasColumn('tb_role_dashboard', 'mobile_layout_json')) {
            return;
        }

        $dashboardIds = Dashboard::query()
            ->whereIn('code', [Dashboard::CODE_DEFAULT, Dashboard::CODE_ADMIN])
            ->pluck('code', 'id');

        $rows = DB::table('tb_role_dashboard')
            ->whereIn('dashboard_id', $dashboardIds->keys()->all())
            ->whereNotNull('mobile_layout_json')
            ->get(['id', 'dashboard_id', 'mobile_layout_json']);

        foreach ($rows as $row) {
            $code = (string) ($dashboardIds[$row->dashboard_id] ?? Dashboard::CODE_DEFAULT);
            $decoded = json_decode((string) $row->mobile_layout_json, true);
            $layout = MobileHomeLayoutDefinition::normalize($decoded, $code);
            if (in_array('collection_stats', $layout['widgets'], true)) {
                continue;
            }
            $layout['widgets'] = $this->insertCollectionStats($layout['widgets']);
            DB::table('tb_role_dashboard')
                ->where('id', $row->id)
                ->update([
                    'mobile_layout_json' => json_encode($layout, JSON_UNESCAPED_UNICODE),
                    'updated_at' => now(),
                ]);
        }
    }

    public function down(): void
    {
        // ไม่ย้อน widget — การเอาออกทำให้หน้าแรกสถิติหายอีก
    }

    /**
     * @param  list<string>  $widgets
     * @return list<string>
     */
    private function insertCollectionStats(array $widgets): array
    {
        $out = [];
        $inserted = false;
        foreach ($widgets as $widget) {
            $out[] = $widget;
            if ($widget === 'employee_profile') {
                $out[] = 'collection_stats';
                $inserted = true;
            }
        }
        if (! $inserted) {
            array_splice($out, min(1, count($out)), 0, ['collection_stats']);
        }

        return array_values(array_unique($out));
    }
};
