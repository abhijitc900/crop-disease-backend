<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Model files
    |--------------------------------------------------------------------------
    |
    | The ONNX graph and its external .data sidecar must stay together.
    |
    */

    'model_path' => storage_path('app/models/efficientnet_v2_s_best.onnx'),

    'classes_path' => storage_path('app/models/classes.json'),

    'input_name' => env('AI_INPUT_NAME', 'input'),

    'image_size' => 224,

    /*
    |--------------------------------------------------------------------------
    | Preprocessing
    |--------------------------------------------------------------------------
    |
    | stretch     : the model card's resize((224, 224)) behaviour
    | center_crop : resize shorter side to 256, then center-crop 224
    | leaf_crop   : detect the largest leaf region, crop it, then resize
    |
    */

    'preprocess_mode' => env('AI_PREPROCESS_MODE', 'leaf_crop'),

    /*
    |--------------------------------------------------------------------------
    | Test-time augmentation
    |--------------------------------------------------------------------------
    */

    'tta' => (bool) env('AI_TTA', true),

    /*
    |--------------------------------------------------------------------------
    | Leaf detection
    |--------------------------------------------------------------------------
    */

    'leaf_detection' => [
        'enabled' => (bool) env('AI_LEAF_DETECTION', true),
        'min_area_ratio' => (float) env('AI_LEAF_MIN_AREA', 0.08),
        'padding' => (float) env('AI_LEAF_PADDING', 0.08),
        'blur_threshold' => (float) env('AI_BLUR_THRESHOLD', 18.0),
        'brightness_min' => (float) env('AI_BRIGHTNESS_MIN', 35.0),
        'brightness_max' => (float) env('AI_BRIGHTNESS_MAX', 235.0),
    ],

    /*
    |--------------------------------------------------------------------------
    | Confidence handling
    |--------------------------------------------------------------------------
    |
    | temperature is fitted on a labelled validation set. 1.0 = raw softmax.
    | The app never presents a raw softmax score as a guaranteed probability.
    |
    */

    'confidence' => [
        'temperature' => (float) env('AI_TEMPERATURE', 1.0),
        'low_confidence' => (float) env('AI_LOW_CONFIDENCE', 0.55),
        'min_margin' => (float) env('AI_MIN_MARGIN', 0.15),
        'fallback_confidence' => (float) env('AI_FALLBACK_CONFIDENCE', 0.65),

        // When the trained model and the AI visual check agree on the class,
        // a lower model confidence is accepted.
        'agreement_confidence' => (float) env('AI_AGREEMENT_CONFIDENCE', 0.35),

        // Share of the model's probability mass that must sit on the crop the
        // vision check named. Below this the model does not "believe" the crop.
        'min_crop_support' => (float) env('AI_MIN_CROP_SUPPORT', 0.10),
    ],

    /*
    |--------------------------------------------------------------------------
    | AI vision check (leaf gate + second opinion)
    |--------------------------------------------------------------------------
    |
    | A vision-language model looks at the photo first. It decides whether the
    | picture really is a plant leaf, names the crop and gives an independent
    | disease opinion. The trained EfficientNet then classifies the leaf
    | inside that crop. When no API key is set the app falls back to the
    | local model only, which cannot reliably reject non-leaf pictures.
    |
    | provider: anthropic | gemini
    |
    */

    'vision' => [
        'enabled' => (bool) env('AI_VISION_ENABLED', true),
        'provider' => env('AI_VISION_PROVIDER', 'gemini'),
        'timeout' => (int) env('AI_VISION_TIMEOUT', 60),
        'max_side' => (int) env('AI_VISION_MAX_SIDE', 1024),

        // Reject a photo as "not a leaf" only when the vision model is at
        // least this sure about it.
        'min_reject_confidence' => (float) env('AI_VISION_MIN_REJECT', 0.6),

        'anthropic' => [
            'key' => env('ANTHROPIC_API_KEY'),
            'model' => env('AI_VISION_MODEL', 'claude-sonnet-5-5'),
            'version' => '2023-06-01',
        ],

        'gemini' => [
            'key' => env('GEMINI_API_KEY'),
            'model' => env('GEMINI_MODEL', 'gemini-3.1-pro-preview'),
        ],
    ],

];
