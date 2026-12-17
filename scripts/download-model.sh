#!/usr/bin/env bash
set -euo pipefail

MODEL_DIR="storage/app/models"
BASE_URL="https://huggingface.co/BiernyVR/crop-disease-classifier/resolve/main"

mkdir -p "$MODEL_DIR"

download() {
  local filename="$1"
  echo "Downloading ${filename}..."
  curl -fL --retry 3 --retry-delay 2 \
    "${BASE_URL}/${filename}" \
    -o "${MODEL_DIR}/${filename}"
}

download "efficientnet_v2_s_best.onnx"
download "efficientnet_v2_s_best.onnx.data"
download "classes.json"

echo
echo "Model files downloaded:"
ls -lh "$MODEL_DIR"
