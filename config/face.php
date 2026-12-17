<?php

return [
    // Cosine similarity (0..1) a live selfie must reach against an enrolled template.
    // MobileFaceNet-style embeddings: ~0.6 is a sensible start; raise to be stricter.
    'threshold' => (float) env('FACE_MATCH_THRESHOLD', 0.65),

    // Number of selfies required at enrollment, and the embedding size range accepted.
    'min_enroll' => 3,
    'max_templates' => 5,
    'min_dims' => 64,
    'max_dims' => 512,

    // Punch photos (check-in / check-out selfies): kept in private storage, shown only to the
    // employee and to Admin/HR, and deleted automatically after this many days.
    'photo_retention_days' => (int) env('PUNCH_PHOTO_RETENTION_DAYS', 90),
    'photo_max_width' => 480,
    'photo_max_bytes' => 600 * 1024, // decoded upload size cap
];
