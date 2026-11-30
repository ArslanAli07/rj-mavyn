<?php

return [
    // Never send mail inline during checkout, even when the general queue uses sync.
    'connection' => env('NOTIFICATION_QUEUE_CONNECTION', 'database'),
    // Own queue so order emails never wait behind a backlog of other jobs (e.g. image thumbnails); the
    // scheduled worker in routes/console.php always empties this queue first.
    'queue' => env('NOTIFICATION_QUEUE', 'notifications'),
];
