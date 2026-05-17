<?php

namespace App\Http\Controllers\Concerns;

use App\Support\AuditLogRecorder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

trait HandlesListExportAndBulk
{
    /**
     * @param  class-string<Model>  $modelClass
     * @param  array<int, string>  $queryKeys
     */
    protected function respondListBulkAction(
        Request $request,
        string $modelClass,
        string $routeName,
        string $sessionKey,
        array $queryKeys,
        callable $deleteRecord,
        bool $deleteIsSoftInactive = false,
        array $softDeleteExtra = []
    ): JsonResponse {
        $request->validate([
            'action' => 'required|in:suspend,activate,delete',
            'ids' => 'required|array|min:1|max:500',
            'ids.*' => 'integer',
        ]);

        $action = $request->input('action');
        $ids = array_values(array_unique(array_map('intval', $request->input('ids', []))));

        /** @var Model $prototype */
        $prototype = new $modelClass;
        $table = $prototype->getTable();
        $keyName = $prototype->getKeyName();

        $items = $modelClass::query()->whereIn($keyName, $ids)->get()->keyBy($keyName);

        $processed = 0;
        $skipped = [];

        foreach ($ids as $id) {
            /** @var Model|null $record */
            $record = $items->get($id);
            if (! $record) {
                $skipped[] = ['id' => $id, 'name' => "#{$id}", 'reason' => 'ไม่พบข้อมูล'];

                continue;
            }

            $label = $this->bulkRecordLabel($record);

            try {
                if ($action === 'suspend') {
                    if (! $this->recordHasInactiveColumn($record)) {
                        $skipped[] = ['id' => $id, 'name' => $label, 'reason' => 'ไม่รองรับการระงับ'];

                        continue;
                    }
                    if ((int) $record->getAttribute('inactive') === 1) {
                        $skipped[] = ['id' => $id, 'name' => $label, 'reason' => 'ระงับอยู่แล้ว'];

                        continue;
                    }
                    $record->update(['inactive' => 1]);
                } elseif ($action === 'activate') {
                    if (! $this->recordHasInactiveColumn($record)) {
                        $skipped[] = ['id' => $id, 'name' => $label, 'reason' => 'ไม่รองรับการเปิดใช้งาน'];

                        continue;
                    }
                    if ((int) $record->getAttribute('inactive') === 0) {
                        $skipped[] = ['id' => $id, 'name' => $label, 'reason' => 'ใช้งานอยู่แล้ว'];

                        continue;
                    }
                    $record->update(['inactive' => 0]);
                } else {
                    if ($deleteIsSoftInactive) {
                        // เหมือน destroy รายเดียว: ลบ = ตั้ง inactive (ทำซ้ำได้ถ้าระงับอยู่แล้ว)
                        $record->update(array_merge(['inactive' => 1], $softDeleteExtra));
                    } else {
                        $deleteRecord($record);
                    }
                }

                $processed++;
            } catch (\RuntimeException $e) {
                $skipped[] = ['id' => $id, 'name' => $label, 'reason' => $e->getMessage()];
            } catch (\Throwable) {
                $skipped[] = ['id' => $id, 'name' => $label, 'reason' => 'เกิดข้อผิดพลาด'];
            }
        }

        $verbs = ['suspend' => 'ระงับ', 'activate' => 'เปิดใช้งาน', 'delete' => 'ลบ'];
        $verb = $verbs[$action] ?? $action;

        if ($processed === 0) {
            return $this->respondAfterListMutation(
                $request,
                $routeName,
                $sessionKey,
                $queryKeys,
                'error',
                "ไม่สามารถ{$verb}รายการที่เลือกได้".($skipped !== [] ? ' (ข้าม '.count($skipped).' รายการ)' : '')
            );
        }

        $message = "{$verb}สำเร็จ {$processed} รายการ";
        if ($skipped !== []) {
            $message .= ' · ข้าม '.count($skipped).' รายการ';
        }

        AuditLogRecorder::recordBulk(
            $this->bulkModuleFromRoute($routeName),
            $action,
            $processed,
            $ids,
            $skipped
        );

        $response = $this->respondAfterListMutation(
            $request,
            $routeName,
            $sessionKey,
            $queryKeys,
            'success',
            $message
        );

        if ($response instanceof JsonResponse) {
            $data = $response->getData(true);
            $data['processed'] = $processed;
            $data['skipped'] = $skipped;

            return response()->json($data, 200);
        }

        return $response;
    }

    protected function resolvePerPage(Request $request, int $default = 20, array $allowed = [10, 20, 40, 100]): int
    {
        $perPage = (int) $request->input('per_page', $default);

        return in_array($perPage, $allowed, true) ? $perPage : $default;
    }

    protected function recordHasInactiveColumn(Model $record): bool
    {
        return array_key_exists('inactive', $record->getAttributes())
            || in_array('inactive', $record->getFillable(), true);
    }

    protected function bulkRecordLabel(Model $record): string
    {
        foreach (['display_name', 'full_name', 'sup_name', 'hospital_name', 'shot_name', 'waste_name', 'parent_zone_name', 'name'] as $attr) {
            $val = $record->getAttribute($attr);
            if (is_string($val) && trim($val) !== '') {
                return trim($val);
            }
        }

        return '#'.$record->getKey();
    }

    protected function bulkModuleFromRoute(string $routeName): string
    {
        return explode('.', $routeName)[0] ?? $routeName;
    }
}
