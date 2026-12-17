<?php

require __DIR__.'/../vendor/autoload.php';

use OnnxRuntime\Model;

$modelPath = __DIR__.'/../storage/app/models/efficientnet_v2_s_best.onnx';
$ffiSetting = strtolower(trim((string) ini_get('ffi.enable')));
$ffiUsable = extension_loaded('ffi') && in_array($ffiSetting, ['1', 'on', 'true', 'yes'], true);

if (! extension_loaded('ffi')) {
    fwrite(STDERR, "FFI is not enabled in this PHP CLI.\n");
    exit(1);
}

if (! $ffiUsable) {
    fwrite(STDERR, "FFI is loaded but restricted by ffi.enable=\"{$ffiSetting}\".\n");
    fwrite(STDERR, "Run: php -d ffi.enable=1 scripts/check-onnx.php\n");
    fwrite(STDERR, "Or set ffi.enable=On in the CLI/Apache/FPM php.ini and restart PHP.\n");
    exit(1);
}

if (! is_file($modelPath) || ! is_file($modelPath.'.data')) {
    fwrite(STDERR, "Model and external .data files are required in storage/app/models.\n");
    exit(1);
}

$model = new Model($modelPath);

echo "ONNX model loaded successfully.\n";
echo "Inputs:\n";
var_export($model->inputs());
echo "\nOutputs:\n";
var_export($model->outputs());
echo "\n";
