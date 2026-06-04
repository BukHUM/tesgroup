<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Validation\Rule;

class UserEmployeeQrService
{
    public function __construct(
        private readonly UserQrCodeGenerator $generator,
    ) {}

    /**
     * สร้างและบันทึก qrcode ถ้ายังไม่มี
     */
    public function assignIfEmpty(User $user): string
    {
        $existing = $this->normalizedQrcode($user->qrcode);
        if ($existing !== null) {
            return $existing;
        }

        return $this->persistNewCode($user, rotating: false);
    }

    /**
     * ออกบัตรใหม่ — ถ้ารูปแบบ EMP-{รหัสพนักงาน} ซ้ำกับบัตรเดิม จะต่อท้าย -2, -3, ...
     */
    public function rotate(User $user): string
    {
        return $this->persistNewCode($user, rotating: true);
    }

    public static function uniqueAmongActiveRule(?int $ignoreUserId = null): \Illuminate\Validation\Rules\Unique
    {
        $rule = Rule::unique('tb_user', 'qrcode')
            ->where(fn ($q) => $q->where('inactive', 0)
                ->whereNotNull('qrcode')
                ->where('qrcode', '!=', ''));

        if ($ignoreUserId !== null) {
            $rule->ignore($ignoreUserId);
        }

        return $rule;
    }

    public function isTakenByActiveUser(string $qrcode, ?int $ignoreUserId = null): bool
    {
        $qrcode = trim($qrcode);
        if ($qrcode === '') {
            return false;
        }

        $query = User::query()
            ->where('inactive', 0)
            ->where('qrcode', $qrcode);

        if ($ignoreUserId !== null) {
            $query->where('id', '!=', $ignoreUserId);
        }

        return $query->exists();
    }

    private function persistNewCode(User $user, bool $rotating): string
    {
        $base = $this->generator->fromEmployeeCode((string) ($user->user_code ?? ''));
        $code = $base;

        if ($rotating) {
            $current = $this->normalizedQrcode($user->qrcode);
            if ($current === $code || $this->isTakenByActiveUser($code, (int) $user->id)) {
                $code = $this->nextAvailableSuffixCode($base, (int) $user->id);
            }
        } elseif ($this->isTakenByActiveUser($code, (int) $user->id)) {
            throw new \RuntimeException('รหัส QR นี้ถูกใช้โดยพนักงานอื่นแล้ว');
        }

        $user->forceFill([
            'qrcode' => $code,
            'update_by' => auth()->id(),
        ])->save();

        return $code;
    }

    private function nextAvailableSuffixCode(string $base, int $ignoreUserId): string
    {
        for ($suffix = 2; $suffix <= 99; $suffix++) {
            $candidate = $base.'-'.$suffix;
            if (strlen($candidate) > 50) {
                break;
            }
            if (! $this->isTakenByActiveUser($candidate, $ignoreUserId)) {
                return $candidate;
            }
        }

        throw new \RuntimeException('ไม่สามารถออกบัตร QR ใหม่ได้ — ลองเปลี่ยนรหัสพนักงานหรือติดต่อผู้ดูแลระบบ');
    }

    private function normalizedQrcode(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed !== '' ? $trimmed : null;
    }
}
