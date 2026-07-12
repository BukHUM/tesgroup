<?php

use App\Models\Dashboard;
use App\Support\MobileHomeLayoutDefinition;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * เปิด widget factory_ops_stats บนแดชบอร์ด admin/executive ที่บันทึกไว้แล้ว
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tb_dashboard')) {
            return;
        }

        $rows = DB::table('tb_dashboard')
            ->whereIn('code', [Dashboard::CODE_ADMIN, Dashboard::CODE_EXECUTIVE])
            ->where('inactive', 0)
            ->get(['id', 'code', 'mobile_layout_json']);

        foreach ($rows as $row) {
            $raw = $row->mobile_layout_json;
            $decoded = is_string($raw) ? json_decode($raw, true) : null;
            $layout = MobileHomeLayoutDefinition::normalize(
                is_array($decoded) ? $decoded : null,
                (string) $row->code,
            );

            if (in_array('factory_ops_stats', $layout['widgets'], true)) {
                continue;
            }

            $widgets = $layout['widgets'];
            $insertAt = array_search('collection_stats', $widgets, true);
            if ($insertAt === false) {
                $insertAt = array_search('executive_overview', $widgets, true);
            }
            if ($insertAt === false) {
                $widgets[] = 'factory_ops_stats';
            } else {
                array_splice($widgets, $insertAt + 1, 0, ['factory_ops_stats']);
            }

            $layout['widgets'] = array_values(array_unique($widgets));
            DB::table('tb_dashboard')->where('id', $row->id)->update([
                'mobile_layout_json' => json_encode($layout, JSON_UNESCAPED_UNICODE),
            ]);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('tb_dashboard')) {
            return;
        }

        $rows = DB::table('tb_dashboard')
            ->whereIn('code', [Dashboard::CODE_ADMIN, Dashboard::CODE_EXECUTIVE])
            ->get(['id', 'code', 'mobile_layout_json']);

        foreach ($rows as $row) {
            $raw = $row->mobile_layout_json;
            $decoded = is_string($raw) ? json_decode($raw, true) : null;
            if (! is_array($decoded) || ! isset($decoded['widgets']) || ! is_array($decoded['widgets'])) {
                continue;
            }
            $decoded['widgets'] = array_values(array_filter(
                $decoded['widgets'],
                static fn ($w) => $w !== 'factory_ops_stats',
            ));
            DB::table('tb_dashboard')->where('id', $row->id)->update([
                'mobile_layout_json' => json_encode($decoded, JSON_UNESCAPED_UNICODE),
            ]);
        }
    }
};
