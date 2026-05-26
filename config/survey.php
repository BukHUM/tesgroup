<?php

return [

    'media' => [
        'max_items' => (int) env('SURVEY_MEDIA_MAX_ITEMS', 6),
        'max_image_bytes' => (int) env('SURVEY_MEDIA_MAX_IMAGE_BYTES', 1024 * 1024),
        'max_video_bytes' => (int) env('SURVEY_MEDIA_MAX_VIDEO_BYTES', 12 * 1024 * 1024),
        'image_max_side' => (int) env('SURVEY_MEDIA_IMAGE_MAX_SIDE', 1600),
        'image_jpeg_quality' => (int) env('SURVEY_MEDIA_JPEG_QUALITY', 82),
        'disk' => env('SURVEY_MEDIA_DISK', 'local'),
        'path_prefix' => 'survey-media',
    ],

];
