<?php

namespace App\Services\AI;

use OnnxRuntime\Model;
use RuntimeException;
use Throwable;

class OnnxModelService
{
    private ?Model $model = null;

    private ?array $inputNames = null;

    public function isReady(): bool
    {
        return is_file($this->modelPath())
            && is_file($this->modelPath().'.data')
            && is_file($this->classesPath())
            && $this->ffiUsable();
    }

    /**
     * FFI can be loaded while still being blocked from runtime cdef() calls.
     * `preload` only allows FFI inside files listed in ffi.preload, which this
     * app does not use, so it must be treated as unavailable.
     */
    public function ffiUsable(): bool
    {
        if (! extension_loaded('ffi') || ! class_exists(\FFI::class)) {
            return false;
        }

        $setting = strtolower(trim((string) ini_get('ffi.enable')));

        return in_array($setting, ['1', 'on', 'true', 'yes'], true);
    }

    public function unavailableReason(): string
    {
        if (! extension_loaded('ffi')) {
            return 'PHP FFI extension is not installed for this runtime.';
        }

        if (! $this->ffiUsable()) {
            return 'PHP FFI is restricted by ffi.enable="'.(string) ini_get('ffi.enable').'". Set ffi.enable=On in php.ini, or start the API with: php -d ffi.enable=1 artisan serve';
        }

        if (! is_file($this->modelPath()) || ! is_file($this->modelPath().'.data')) {
            return 'ONNX model or its external .data weights file is missing from storage/app/models.';
        }

        if (! is_file($this->classesPath())) {
            return 'classes.json is missing from storage/app/models.';
        }

        return 'The local ONNX model is not ready.';
    }

    public function model(): Model
    {
        if ($this->model !== null) {
            return $this->model;
        }

        if (! $this->ffiUsable()) {
            throw new RuntimeException('Unable to load ONNX model: '.$this->unavailableReason());
        }

        if (! is_file($this->modelPath()) || ! is_file($this->modelPath().'.data')) {
            throw new RuntimeException('ONNX model or its external .data weights file is missing.');
        }

        try {
            $this->model = new Model($this->modelPath());
        } catch (Throwable $exception) {
            throw new RuntimeException('Unable to load ONNX model: '.$exception->getMessage(), 0, $exception);
        }

        return $this->model;
    }

    /**
     * @return list<array{name: string, type: string, shape: array}>
     */
    public function inputs(): array
    {
        return $this->model()->inputs();
    }

    /**
     * @return list<array{name: string, type: string, shape: array}>
     */
    public function outputs(): array
    {
        return $this->model()->outputs();
    }

    public function inputName(): string
    {
        $configured = (string) config('ai.input_name', 'input');

        if ($this->inputNames === null) {
            $this->inputNames = array_map(
                fn (array $input) => (string) ($input['name'] ?? ''),
                $this->inputs()
            );
        }

        if (in_array($configured, $this->inputNames, true)) {
            return $configured;
        }

        return $this->inputNames[0] ?? $configured;
    }

    public function classes(): array
    {
        if (! is_file($this->classesPath())) {
            throw new RuntimeException('classes.json is missing from storage/app/models.');
        }

        $decoded = json_decode(file_get_contents($this->classesPath()), true, flags: JSON_THROW_ON_ERROR);

        if (! isset($decoded['classes']) || ! is_array($decoded['classes'])) {
            throw new RuntimeException('Invalid classes.json format; expected a "classes" array.');
        }

        return $decoded['classes'];
    }

    public function modelPath(): string
    {
        return (string) config('ai.model_path', storage_path('app/models/efficientnet_v2_s_best.onnx'));
    }

    private function classesPath(): string
    {
        return (string) config('ai.classes_path', storage_path('app/models/classes.json'));
    }
}
