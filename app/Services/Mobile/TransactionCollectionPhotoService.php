<?php

namespace App\Services\Mobile;

use App\Models\Transaction;
use App\Models\TransactionCollectionPhoto;
use App\Support\GeoMaps;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class TransactionCollectionPhotoService
{
    public const MIN_PHOTOS_REQUIRED = 1;

    public function countActive(int $transactionId): int
    {
        return TransactionCollectionPhoto::query()
            ->where('transaction_id', $transactionId)
            ->where('inactive', 0)
            ->count();
    }

    public function hasRequiredPhotos(int $transactionId): bool
    {
        return $this->countActive($transactionId) >= self::MIN_PHOTOS_REQUIRED;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listForTransaction(int $transactionId): array
    {
        return TransactionCollectionPhoto::query()
            ->where('transaction_id', $transactionId)
            ->where('inactive', 0)
            ->orderBy('id')
            ->get()
            ->map(fn (TransactionCollectionPhoto $p) => [
                'id' => (int) $p->id,
                'kind' => (string) $p->kind,
                'taken_at' => $p->taken_at?->toIso8601String(),
            ])
            ->all();
    }

    /**
     * @return list<array{id: int, kind: string, url: string, taken_at: ?string}>
     */
    public function listWithPublicUrls(int $transactionId): array
    {
        return TransactionCollectionPhoto::query()
            ->where('transaction_id', $transactionId)
            ->where('inactive', 0)
            ->orderBy('id')
            ->get()
            ->map(function (TransactionCollectionPhoto $photo) {
                $path = trim((string) $photo->storage_path);

                return [
                    'id' => (int) $photo->id,
                    'kind' => (string) $photo->kind,
                    'url' => $path !== '' ? Storage::disk('public')->url($path) : '',
                    'taken_at' => $photo->taken_at?->toIso8601String(),
                ];
            })
            ->all();
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{ok: bool, message: string, photo?: array<string, mixed>}
     */
    public function saveFromBase64(Transaction $transaction, array $input, int $userId): array
    {
        $base64 = trim((string) ($input['base64'] ?? $input['image'] ?? ''));
        if ($base64 === '') {
            return ['ok' => false, 'message' => 'ไม่พบรูปภาพ'];
        }

        if (str_contains($base64, ',')) {
            $base64 = (string) Str::after($base64, ',');
        }

        $binary = base64_decode($base64, true);
        if ($binary === false || $binary === '') {
            return ['ok' => false, 'message' => 'รูปภาพไม่ถูกต้อง'];
        }

        $kind = trim((string) ($input['kind'] ?? 'evidence'));
        if (! in_array($kind, ['before', 'after', 'evidence'], true)) {
            $kind = 'evidence';
        }

        $path = sprintf(
            'collection-photos/%d/%s_%s.jpg',
            (int) $transaction->id,
            $kind,
            now()->format('YmdHis').'_'.Str::random(6),
        );

        Storage::disk('public')->put($path, $binary);

        $coords = GeoMaps::fromInput($input);
        $photoData = [
            'transaction_id' => (int) $transaction->id,
            'kind' => $kind,
            'storage_path' => $path,
            'taken_by' => $userId,
            'taken_at' => now(),
            'inactive' => 0,
        ];
        if ($coords !== null) {
            $photoData['latitude'] = (string) $coords['lat'];
            $photoData['longitude'] = (string) $coords['lng'];
        }

        $photo = TransactionCollectionPhoto::query()->create($photoData);

        return [
            'ok' => true,
            'message' => '',
            'photo' => [
                'id' => (int) $photo->id,
                'kind' => $kind,
                'count' => $this->countActive((int) $transaction->id),
                'photos_required' => self::MIN_PHOTOS_REQUIRED,
                'photos_complete' => $this->hasRequiredPhotos((int) $transaction->id),
            ],
        ];
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function delete(int $photoId, int $userId): array
    {
        $photo = TransactionCollectionPhoto::query()
            ->where('id', $photoId)
            ->where('inactive', 0)
            ->first();

        if ($photo === null) {
            return ['ok' => false, 'message' => 'ไม่พบรูป'];
        }

        $photo->inactive = 1;
        $photo->save();

        return ['ok' => true, 'message' => ''];
    }
}
