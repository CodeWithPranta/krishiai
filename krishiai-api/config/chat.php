<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Chat Image Retention
    |--------------------------------------------------------------------------
    |
    | Chat photos are removed from storage after this many days so the media
    | bucket does not grow forever. The database row is kept, but its image
    | path is cleared by the scheduled cleanup command.
    |
    */

    'image_retention_days' => (int) env('CHAT_IMAGE_RETENTION_DAYS', 30),

];
