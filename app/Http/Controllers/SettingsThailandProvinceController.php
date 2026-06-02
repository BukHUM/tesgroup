<?php

namespace App\Http\Controllers;

use App\Models\ParentZone;
use App\Models\ThailandProvince;
use App\Services\ThailandProvinceCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SettingsThailandProvinceController extends Controller
{
    public function index(ThailandProvinceCatalog $catalog): View
    {
        $provinces = ThailandProvince::query()
            ->orderBy('region_code')
            ->orderBy('sort_order')
            ->orderBy('name_th')
            ->get()
            ->groupBy('region_code');

        return view('settings.thailand-provinces', [
            'grouped' => $provinces,
            'regionLabels' => $catalog->regionLabels(),
            'regionCodes' => ParentZone::STANDARD_REGION_CODES,
            'dataSource' => ThailandProvince::query()->active()->exists()
                ? $catalog->maps()['source']
                : 'config',
            'totalActive' => ThailandProvince::query()->active()->count(),
        ]);
    }

    public function store(Request $request, ThailandProvinceCatalog $catalog): RedirectResponse
    {
        $validated = $this->validateProvince($request);

        ThailandProvince::create([
            'name_th' => $validated['name_th'],
            'region_code' => $validated['region_code'],
            'aliases' => $this->parseAliases($request->input('aliases_text')),
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'inactive' => false,
        ]);

        $catalog->clearCache();

        return redirect()
            ->route('parent-zones.provinces.index')
            ->with('success', 'เพิ่มจังหวัดแล้ว');
    }

    public function update(Request $request, ThailandProvince $thailandProvince, ThailandProvinceCatalog $catalog): RedirectResponse
    {
        $validated = $this->validateProvince($request, $thailandProvince->id);

        $thailandProvince->update([
            'name_th' => $validated['name_th'],
            'region_code' => $validated['region_code'],
            'aliases' => $this->parseAliases($request->input('aliases_text')),
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'inactive' => $request->boolean('inactive'),
        ]);

        $catalog->clearCache();

        return redirect()
            ->route('parent-zones.provinces.index')
            ->with('success', 'บันทึกจังหวัดแล้ว');
    }

    public function destroy(ThailandProvince $thailandProvince, ThailandProvinceCatalog $catalog): RedirectResponse
    {
        $thailandProvince->delete();
        $catalog->clearCache();

        return redirect()
            ->route('parent-zones.provinces.index')
            ->with('success', 'ลบจังหวัดแล้ว');
    }

    public function syncFromConfig(ThailandProvinceCatalog $catalog): RedirectResponse
    {
        $count = $catalog->syncFromConfig();

        return redirect()
            ->route('parent-zones.provinces.index')
            ->with('success', "ซิงก์จาก config แล้ว ({$count} จังหวัด)");
    }

    /**
     * @return array<string, mixed>
     */
    private function validateProvince(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'name_th' => [
                'required',
                'string',
                'max:100',
                Rule::unique('tb_thailand_province', 'name_th')->ignore($ignoreId),
            ],
            'region_code' => ['required', 'string', Rule::in(ParentZone::STANDARD_REGION_CODES)],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'aliases_text' => ['nullable', 'string', 'max:500'],
            'inactive' => ['nullable', 'boolean'],
        ]);
    }

    /**
     * @return list<string>|null
     */
    private function parseAliases(?string $text): ?array
    {
        if ($text === null || trim($text) === '') {
            return null;
        }

        $parts = preg_split('/[,，\n]+/u', $text) ?: [];
        $list = [];
        foreach ($parts as $part) {
            $part = trim($part);
            if ($part !== '') {
                $list[] = $part;
            }
        }

        return $list === [] ? null : array_values(array_unique($list));
    }
}
