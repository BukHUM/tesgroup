<?php

namespace App\Services;

use App\Models\CollectionSatisfaction;
use App\Models\CollectionSatisfactionMedia;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SurveyMediaStorageService
{
    public function __construct(
        private readonly SurveyMediaProcessor $processor,
    ) {}

    /**
     * @param  array<int, UploadedFile>  $files
     * @return array<int, CollectionSatisfactionMedia>
     */
    public function storeMany(CollectionSatisfaction $satisfaction, array $files): array
    {
        $maxItems = (int) config('survey.media.max_items', 6);
        if (count($files) > $maxItems) {
            throw new \InvalidArgumentException('แนบได้ไม่เกิน '.$maxItems.' ไฟล์');
        }

        $disk = (string) config('survey.media.disk', 'local');
        $prefix = trim((string) config('survey.media.path_prefix', 'survey-media'), '/');
        $saved = [];

        foreach (array_values($files) as $index => $file) {
            if (! $file instanceof UploadedFile || ! $file->isValid()) {
                continue;
            }

            $processed = $this->processor->process($file);
            $filename = Str::uuid()->toString().'.'.$processed['extension'];
            $path = $prefix.'/'.$satisfaction->transaction_id.'/'.$satisfaction->id.'/'.$filename;

            Storage::disk($disk)->put($path, $processed['contents']);

            $saved[] = CollectionSatisfactionMedia::create([
                'collection_satisfaction_id' => $satisfaction->id,
                'media_type' => $processed['media_type'],
                'storage_path' => $path,
                'original_name' => $processed['original_name'],
                'mime_type' => $processed['mime_type'],
                'file_size' => strlen($processed['contents']),
                'sort_order' => $index,
            ]);
        }

        return $saved;
    }
}
