<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

trait DeletesInactiveThenPermanent
{
    /**
     * ใช้งานอยู่ → ตั้ง inactive = 1 | ระงับแล้ว → ลบถาวร (หลังตรวจสอบอ้างอิง)
     *
     * @param  array<string, mixed>  $softExtra  ฟิลด์เพิ่มตอนระงับ เช่น updated_by, update_by
     * @return bool true = เพิ่งระงับ (เคยใช้งาน), false = ลบถาวรแล้ว
     */
    protected function deleteWithInactiveThenPermanent(
        Model $record,
        array $softExtra,
        callable $assertCanPermanentlyDelete
    ): bool {
        if ((int) $record->getAttribute('inactive') === 0) {
            $record->update(array_merge(['inactive' => 1], $softExtra));

            return true;
        }

        $assertCanPermanentlyDelete($record);
        $record->delete();

        return false;
    }

    protected function inactiveDeleteMessages(bool $wasActive, string $suspendMessage, string $permanentMessage): string
    {
        return $wasActive ? $suspendMessage : $permanentMessage;
    }

    protected function respondInactiveAwareDestroy(
        Request $request,
        string $routeName,
        string $sessionKey,
        array $queryKeys,
        bool $wasActive,
        string $suspendMessage,
        string $permanentMessage
    ): RedirectResponse|JsonResponse {
        return $this->respondAfterListMutation(
            $request,
            $routeName,
            $sessionKey,
            $queryKeys,
            'success',
            $this->inactiveDeleteMessages($wasActive, $suspendMessage, $permanentMessage)
        );
    }

    protected function respondInactiveAwareDestroyError(
        Request $request,
        string $routeName,
        string $sessionKey,
        array $queryKeys,
        \RuntimeException $e
    ): RedirectResponse|JsonResponse {
        return $this->respondAfterListMutation(
            $request,
            $routeName,
            $sessionKey,
            $queryKeys,
            'error',
            'ไม่สามารถลบได้: '.$e->getMessage()
        );
    }
}
