<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TransactionEntryTemplate extends Model
{
    public const TYPE_SCHEDULE = 'schedule';

    public const TYPE_PLAN = 'plan';

    /** @var array{schedule: array, plan: array}|null */
    private static ?array $formRowsCache = null;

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
     * โหลดเทมเพลตรอบเก็บ + แผนงานครั้งเดียว (ใช้ในหน้าบันทึกรายการ)
     *
     * @return array{schedule: array<int, array<string, mixed>>, plan: array<int, array<string, mixed>>}
     */
    public static function formRowsForCreatePage(): array
    {
        if (self::$formRowsCache !== null) {
            return self::$formRowsCache;
        }

        $defaults = [
            'schedule' => config('transaction_entry_templates.schedule_templates', []),
            'plan' => config('transaction_entry_templates.plan_templates', []),
        ];

        try {
            $templates = self::query()
                ->active()
                ->whereIn('template_type', [self::TYPE_SCHEDULE, self::TYPE_PLAN])
                ->orderBy('template_type')
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();

            if ($templates->isEmpty()) {
                return self::$formRowsCache = $defaults;
            }

            $byType = $templates->groupBy('template_type');
            $schedule = $byType->get(self::TYPE_SCHEDULE, collect());
            $plan = $byType->get(self::TYPE_PLAN, collect());

            return self::$formRowsCache = [
                'schedule' => $schedule->isNotEmpty()
                    ? $schedule->map(fn (self $t) => $t->toScheduleFormRow())->all()
                    : $defaults['schedule'],
                'plan' => $plan->isNotEmpty()
                    ? $plan->map(fn (self $t) => $t->toPlanFormRow())->all()
                    : $defaults['plan'],
            ];
        } catch (\Throwable) {
            // table missing etc.
        }

        return self::$formRowsCache = $defaults;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function scheduleRowsForForm(): array
    {
        return self::formRowsForCreatePage()['schedule'];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function planRowsForForm(): array
    {
        return self::formRowsForCreatePage()['plan'];
    }
}
