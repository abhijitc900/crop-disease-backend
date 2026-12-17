#!/usr/bin/env bash
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
HOST="${HOST:-0.0.0.0}"
PORT="${PORT:-8000}"

# The ONNX runtime needs FFI at runtime. Some PHP installs default to
# ffi.enable=preload, which blocks the FFI::cdef() call. `artisan serve` starts
# a child PHP process and does not forward -d flags, so run the built-in server
# directly with Laravel's router script.
cd "$ROOT/public"
exec php -d ffi.enable=1 -S "$HOST:$PORT" \
    "$ROOT/vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php"
