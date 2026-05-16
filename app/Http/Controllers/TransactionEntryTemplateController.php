<?php

namespace App\Http\Controllers;

use App\Models\TransactionEntryTemplate;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TransactionEntryTemplateController extends Controller
{
    public function index(Request $request)
    {
        $type = $request->get('type', 'all');
        $query = TransactionEntryTemplate::query()->orderBy('template_type')->orderBy('sort_order')->orderBy('id');

        if (in_array($type, [TransactionEntryTemplate::TYPE_SCHEDULE, TransactionEntryTemplate::TYPE_PLAN], true)) {
            $query->where('template_type', $type);
        }

        $templates = $query->paginate(25)->withQueryString();

        return view('transaction_entry_templates.index', compact('templates', 'type'));
    }

    public function create(Request $request)
    {
        $template = new TransactionEntryTemplate;
        $template->template_type = $request->get('type', TransactionEntryTemplate::TYPE_SCHEDULE);
        $template->inactive = 0;
        $template->sort_order = 0;

        return view('transaction_entry_templates.create', [
            'template' => $template,
            'types' => TransactionEntryTemplate::types(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        TransactionEntryTemplate::create($data);

        return redirect()->route('transaction-entry-templates.index', ['type' => $data['template_type']])
            ->with('success', 'เพิ่มเทมเพลตเรียบร้อยแล้ว');
    }

    public function edit(TransactionEntryTemplate $entryTemplate)
    {
        return view('transaction_entry_templates.edit', [
            'template' => $entryTemplate,
            'types' => TransactionEntryTemplate::types(),
        ]);
    }

    public function update(Request $request, TransactionEntryTemplate $entryTemplate)
    {
        $data = $this->validated($request, $entryTemplate->id);

        $entryTemplate->update($data);

        return redirect()->route('transaction-entry-templates.index', ['type' => $data['template_type']])
            ->with('success', 'บันทึกการแก้ไขเทมเพลตเรียบร้อยแล้ว');
    }

    public function destroy(TransactionEntryTemplate $entryTemplate)
    {
        $type = $entryTemplate->template_type;
        $entryTemplate->delete();

        return redirect()->route('transaction-entry-templates.index', ['type' => $type])
            ->with('success', 'ลบเทมเพลตเรียบร้อยแล้ว');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?int $ignoreId = null): array
    {
        $typeRule = Rule::in([TransactionEntryTemplate::TYPE_SCHEDULE, TransactionEntryTemplate::TYPE_PLAN]);

        $validated = $request->validate([
            'template_type' => ['required', $typeRule],
            'code' => ['nullable', 'string', 'max:64'],
            'label' => 'required|string|max:255',
            'plan_group' => 'nullable|string|max:40',
            'plan_id' => 'nullable|integer|min:0',
            'description' => 'nullable|string|max:2000',
            'sort_order' => 'required|integer|min:0|max:999999',
            'inactive' => 'required|in:0,1',
        ]);

        $validated['code'] = $validated['code'] === null || $validated['code'] === '' ? null : $validated['code'];

        if ($validated['code'] !== null) {
            $q = TransactionEntryTemplate::query()
                ->where('template_type', $validated['template_type'])
                ->where('code', $validated['code']);
            if ($ignoreId !== null) {
                $q->where('id', '!=', $ignoreId);
            }
            if ($q->exists()) {
                throw ValidationException::withMessages([
                    'code' => 'รหัสเทมเพลต (code) ซ้ำในประเภทเดียวกัน',
                ]);
            }
        }

        return $validated;
    }
}
