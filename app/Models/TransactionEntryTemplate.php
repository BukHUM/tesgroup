<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TransactionEntryTemplate extends Model
{
    public const TYPE_SCHEDULE = 'schedule';

    public const TYPE_PLAN = 'plan';

    protected $table = 'tb_transaction_entry_template';

    protected $fillable = [
        'template_type',
        'code',
        'label',
        'plan_group',
        'plan_id',
        'description',
        'sort_order',
        'inactive',
    ];

    protected $casts = [
        'plan_id' => 'integer',
        'sort_order' => 'integer',
        'inactive' => 'integer',
    ];

    public function scopeActive($query)
    {
        return $query->where('inactive', 0);
    }

    public function scopeForType($query, string $type)
    {
        return $query->where('template_type', $type);
    }

    /** แถวสำหรับ dropdown หน้าบันทึกรายการ (รอบเก็บ) */
    public function toScheduleFormRow(): array
    {
        return [
            'code' => $this->code ?? '',
            'label' => $this->label,
            'plan_group' => $this->plan_group,
            'plan_id' => $this->plan_id,
            'hint' => $this->description ?? '',
        ];
    }

    /** แถวสำหรับ dropdown หน้าบันทึกรายการ (แผนงาน) */
    public function toPlanFormRow(): array
    {
        return [
            'code' => $this->code ?? '',
            'label' => $this->label,
            'plan_group' => $this->plan_group,
            'plan_id' => $this->plan_id,
            'days_label' => $this->description ?? '',
        ];
    }

    public static function types(): array
    {
        return [
            self::TYPE_SCHEDULE => 'เทมเพลตรอบเก็บ',
            self::TYPE_PLAN => 'เทมเพลตแผนงาน',
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function scheduleRowsForForm(): array
    {
        try {
            $q = self::query()->active()->forType(self::TYPE_SCHEDULE)->orderBy('sort_order')->orderBy('id');
            if ($q->exists()) {
                return $q->get()->map(fn (self $t) => $t->toScheduleFormRow())->all();
            }
        } catch (\Throwable) {
            // table missing etc.
        }

        return config('transaction_entry_templates.schedule_templates', []);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function planRowsForForm(): array
    {
        try {
            $q = self::query()->active()->forType(self::TYPE_PLAN)->orderBy('sort_order')->orderBy('id');
            if ($q->exists()) {
                return $q->get()->map(fn (self $t) => $t->toPlanFormRow())->all();
            }
        } catch (\Throwable) {
        }

        return config('transaction_entry_templates.plan_templates', []);
    }
}
