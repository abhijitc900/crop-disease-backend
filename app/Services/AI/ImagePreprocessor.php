<?php

namespace App\Services\AI;

use RuntimeException;

class ImagePreprocessor
{
    private const SIZE = 224;

    private const MEAN = [0.485, 0.456, 0.406];

    private const STD = [0.229, 0.224, 0.225];

    private const DETECT_SIZE = 256;

    /**
     * Prepare an image for the model and return quality/leaf metadata.
     *
     * @return array{tensor: array, meta: array<string, mixed>}
     */
    public function prepare(string $imagePath, ?string $mode = null): array
    {
        if (! extension_loaded('gd')) {
            throw new RuntimeException('PHP GD extension is required.');
        }

        $mode = $this->normaliseMode($mode ?? (string) config('ai.preprocess_mode', 'leaf_crop'));

        $source = $this->loadImage($imagePath);
        $source = $this->applyExifOrientation($source, $imagePath);

        $meta = [
            'mode' => $mode,
            'original_width' => imagesx($source),
            'original_height' => imagesy($source),
            'leaf_detected' => false,
            'leaf_ratio' => 0.0,
        ];

        $cropped = match ($mode) {
            'stretch' => $this->copyFull($source),
            'center_crop' => $this->centerCrop($source),
            default => $this->leafCrop($source, $meta),
        };

        $resized = $this->resizeToModel($cropped);
        if ($cropped !== $source) {
            imagedestroy($cropped);
        }
        imagedestroy($source);

        $meta['blur_score'] = round($this->blurScore($resized), 2);
        $meta['brightness'] = round($this->brightness($resized), 2);
        $stats = $this->visualStats($resized);
        $meta['white_ratio'] = round($stats['white_ratio'], 4);
        $meta['mean_saturation'] = round($stats['mean_saturation'], 4);
        $meta['quality'] = $this->quality($meta);

        $tensor = $this->toNchwTensor($resized);
        imagedestroy($resized);

        return [
            'tensor' => $tensor,
            'meta' => $meta,
        ];
    }

    /**
     * Re-encode an upload as a size-limited, correctly rotated JPEG for the
     * vision model. Keeps requests small and makes sure the model sees the
     * photo the same way the user did.
     */
    public function jpegForVision(string $imagePath, int $maxSide = 1024, int $quality = 85): string
    {
        if (! extension_loaded('gd')) {
            throw new RuntimeException('PHP GD extension is required.');
        }

        $source = $this->applyExifOrientation($this->loadImage($imagePath), $imagePath);
        $width = imagesx($source);
        $height = imagesy($source);
        $scale = min(1.0, $maxSide / max(1, max($width, $height)));
        $newWidth = max(1, (int) round($width * $scale));
        $newHeight = max(1, (int) round($height * $scale));

        $canvas = imagecreatetruecolor($newWidth, $newHeight);
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        ob_start();
        imagejpeg($canvas, null, $quality);
        $jpeg = (string) ob_get_clean();

        imagedestroy($canvas);
        imagedestroy($source);

        if ($jpeg === '') {
            throw new RuntimeException('Could not encode the image for the vision model.');
        }

        return $jpeg;
    }

    /**
     * Backwards-compatible helper used by older callers.
     */
    public function toNchwTensor(string|\GdImage $image): array
    {
        if (is_string($image)) {
            $source = $this->applyExifOrientation($this->loadImage($image), $image);
            $resized = $this->resizeToModel($source);
            imagedestroy($source);
        } else {
            $resized = $image;
        }

        $channels = [[], [], []];

        for ($y = 0; $y < self::SIZE; $y++) {
            $rowR = [];
            $rowG = [];
            $rowB = [];

            for ($x = 0; $x < self::SIZE; $x++) {
                $rgb = imagecolorat($resized, $x, $y);
                $r = (($rgb >> 16) & 0xFF) / 255.0;
                $g = (($rgb >> 8) & 0xFF) / 255.0;
                $b = ($rgb & 0xFF) / 255.0;

                $rowR[] = ($r - self::MEAN[0]) / self::STD[0];
                $rowG[] = ($g - self::MEAN[1]) / self::STD[1];
                $rowB[] = ($b - self::MEAN[2]) / self::STD[2];
            }

            $channels[0][] = $rowR;
            $channels[1][] = $rowG;
            $channels[2][] = $rowB;
        }

        if (! is_string($image)) {
            // Caller owns the passed image.
            return [$channels];
        }

        imagedestroy($resized);

        return [$channels];
    }

    /**
     * Horizontal flip of an NCHW tensor. Used for test-time augmentation.
     */
    public function flipTensor(array $tensor): array
    {
        $batch = $tensor[0] ?? [];

        foreach ($batch as $channel => $rows) {
            $batch[$channel] = array_map(
                static fn (array $row) => array_reverse($row),
                $rows
            );
        }

        return [$batch];
    }

    private function normaliseMode(string $mode): string
    {
        return in_array($mode, ['stretch', 'center_crop', 'leaf_crop'], true) ? $mode : 'leaf_crop';
    }

    private function loadImage(string $path): \GdImage
    {
        $contents = @file_get_contents($path);
        $image = $contents === false ? false : @imagecreatefromstring($contents);

        if (! $image) {
            throw new RuntimeException('Could not decode the uploaded image.');
        }

        if (! imageistruecolor($image)) {
            imagepalettetotruecolor($image);
        }

        return $image;
    }

    /**
     * Correct phone-camera rotation. Falls back silently when EXIF is absent.
     */
    private function applyExifOrientation(\GdImage $image, string $path): \GdImage
    {
        if (! function_exists('exif_read_data')) {
            return $image;
        }

        $exif = @exif_read_data($path);
        $orientation = (int) ($exif['Orientation'] ?? 1);

        if ($orientation < 2 || $orientation > 8) {
            return $image;
        }

        $rotated = match ($orientation) {
            2 => $this->flip($image, IMG_FLIP_HORIZONTAL),
            3 => imagerotate($image, 180, 0),
            4 => $this->flip($image, IMG_FLIP_VERTICAL),
            5 => $this->flip(imagerotate($image, -90, 0), IMG_FLIP_HORIZONTAL),
            6 => imagerotate($image, -90, 0),
            7 => $this->flip(imagerotate($image, 90, 0), IMG_FLIP_HORIZONTAL),
            8 => imagerotate($image, 90, 0),
            default => $image,
        };

        if ($rotated !== $image) {
            imagedestroy($image);
        }

        return $rotated;
    }

    private function flip(\GdImage $image, int $mode): \GdImage
    {
        $copy = imagecreatetruecolor(imagesx($image), imagesy($image));
        imagecopy($copy, $image, 0, 0, 0, 0, imagesx($image), imagesy($image));
        imageflip($copy, $mode);

        return $copy;
    }

    private function copyFull(\GdImage $source): \GdImage
    {
        $copy = imagecreatetruecolor(imagesx($source), imagesy($source));
        imagecopy($copy, $source, 0, 0, 0, 0, imagesx($source), imagesy($source));

        return $copy;
    }

    /**
     * Resize shorter side to 256 then center-crop 224.
     */
    private function centerCrop(\GdImage $source): \GdImage
    {
        $w = imagesx($source);
        $h = imagesy($source);
        $scale = 256 / max(1, min($w, $h));
        $nw = max(self::SIZE, (int) round($w * $scale));
        $nh = max(self::SIZE, (int) round($h * $scale));

        $tmp = imagecreatetruecolor($nw, $nh);
        imagecopyresampled($tmp, $source, 0, 0, 0, 0, $nw, $nh, $w, $h);

        $crop = imagecreatetruecolor(self::SIZE, self::SIZE);
        $x = (int) max(0, floor(($nw - self::SIZE) / 2));
        $y = (int) max(0, floor(($nh - self::SIZE) / 2));
        imagecopy($crop, $tmp, 0, 0, $x, $y, self::SIZE, self::SIZE);
        imagedestroy($tmp);

        return $crop;
    }

    /**
     * Find the largest green leaf region, expand its bounding box and crop it.
     * Falls back to the full image when no reliable region is found.
     *
     * @param  array<string, mixed>  $meta
     */
    private function leafCrop(\GdImage $source, array &$meta): \GdImage
    {
        $settings = (array) config('ai.leaf_detection', []);

        if (! ($settings['enabled'] ?? true)) {
            return $this->copyFull($source);
        }

        $w = imagesx($source);
        $h = imagesy($source);
        $scale = self::DETECT_SIZE / max($w, $h);
        $dw = max(1, (int) round($w * $scale));
        $dh = max(1, (int) round($h * $scale));

        $small = imagecreatetruecolor($dw, $dh);
        imagecopyresampled($small, $source, 0, 0, 0, 0, $dw, $dh, $w, $h);

        $mask = [];
        for ($y = 0; $y < $dh; $y++) {
            $row = [];
            for ($x = 0; $x < $dw; $x++) {
                $rgb = imagecolorat($small, $x, $y);
                $r = ($rgb >> 16) & 0xFF;
                $g = ($rgb >> 8) & 0xFF;
                $b = $rgb & 0xFF;

                [$hue, $sat, $val] = $this->rgbToHsv($r, $g, $b);

                $row[] = $hue >= 55 && $hue <= 185 && $sat >= 0.15 && $val >= 0.10;
            }
            $mask[] = $row;
        }

        imagedestroy($small);

        $component = $this->largestComponent($mask, $dw, $dh);
        $areaRatio = $component['area'] / max(1, $dw * $dh);
        $meta['leaf_ratio'] = round($areaRatio, 4);

        $minArea = (float) ($settings['min_area_ratio'] ?? 0.08);

        if ($component['area'] === 0 || $areaRatio < $minArea) {
            return $this->copyFull($source);
        }

        $meta['leaf_detected'] = true;

        $pad = (float) ($settings['padding'] ?? 0.08);
        $boxW = $component['max_x'] - $component['min_x'] + 1;
        $boxH = $component['max_y'] - $component['min_y'] + 1;
        $padX = (int) round($boxW * $pad);
        $padY = (int) round($boxH * $pad);

        $left = max(0, $component['min_x'] - $padX);
        $top = max(0, $component['min_y'] - $padY);
        $right = min($dw - 1, $component['max_x'] + $padX);
        $bottom = min($dh - 1, $component['max_y'] + $padY);

        // Map the detection box back to the original image.
        $sx = (int) floor($left / $scale);
        $sy = (int) floor($top / $scale);
        $sw = max(1, (int) ceil(($right - $left + 1) / $scale));
        $sh = max(1, (int) ceil(($bottom - $top + 1) / $scale));

        $sw = min($sw, $w - $sx);
        $sh = min($sh, $h - $sy);

        $crop = imagecreatetruecolor($sw, $sh);
        imagecopy($crop, $source, 0, 0, $sx, $sy, $sw, $sh);

        $meta['crop'] = ['x' => $sx, 'y' => $sy, 'width' => $sw, 'height' => $sh];

        return $crop;
    }

    /**
     * Breadth-first search for the largest connected green region.
     *
     * @param  array<int, array<int, bool>>  $mask
     * @return array{area: int, min_x: int, min_y: int, max_x: int, max_y: int}
     */
    private function largestComponent(array $mask, int $w, int $h): array
    {
        $visited = array_fill(0, $h, array_fill(0, $w, false));
        $best = ['area' => 0, 'min_x' => 0, 'min_y' => 0, 'max_x' => 0, 'max_y' => 0];

        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                if (! $mask[$y][$x] || $visited[$y][$x]) {
                    continue;
                }

                $queue = [[$x, $y]];
                $visited[$y][$x] = true;
                $area = 0;
                $minX = $x;
                $maxX = $x;
                $minY = $y;
                $maxY = $y;
                $head = 0;

                while ($head < count($queue)) {
                    [$cx, $cy] = $queue[$head++];
                    $area++;

                    if ($cx < $minX) {
                        $minX = $cx;
                    }
                    if ($cx > $maxX) {
                        $maxX = $cx;
                    }
                    if ($cy < $minY) {
                        $minY = $cy;
                    }
                    if ($cy > $maxY) {
                        $maxY = $cy;
                    }

                    foreach ([[1, 0], [-1, 0], [0, 1], [0, -1]] as [$dx, $dy]) {
                        $nx = $cx + $dx;
                        $ny = $cy + $dy;

                        if ($nx < 0 || $ny < 0 || $nx >= $w || $ny >= $h) {
                            continue;
                        }

                        if (! $mask[$ny][$nx] || $visited[$ny][$nx]) {
                            continue;
                        }

                        $visited[$ny][$nx] = true;
                        $queue[] = [$nx, $ny];
                    }
                }

                if ($area > $best['area']) {
                    $best = [
                        'area' => $area,
                        'min_x' => $minX,
                        'min_y' => $minY,
                        'max_x' => $maxX,
                        'max_y' => $maxY,
                    ];
                }
            }
        }

        return $best;
    }

    /**
     * @return array{0: float, 1: float, 2: float} hue in degrees, saturation, value
     */
    private function rgbToHsv(int $r, int $g, int $b): array
    {
        $r /= 255.0;
        $g /= 255.0;
        $b /= 255.0;

        $max = max($r, $g, $b);
        $min = min($r, $g, $b);
        $delta = $max - $min;

        $hue = 0.0;
        if ($delta > 0.0) {
            if ($max === $r) {
                $hue = 60 * fmod((($g - $b) / $delta), 6);
            } elseif ($max === $g) {
                $hue = 60 * ((($b - $r) / $delta) + 2);
            } else {
                $hue = 60 * ((($r - $g) / $delta) + 4);
            }
        }

        if ($hue < 0) {
            $hue += 360;
        }

        $sat = $max <= 0.0 ? 0.0 : $delta / $max;

        return [$hue, $sat, $max];
    }

    private function resizeToModel(\GdImage $source): \GdImage
    {
        $resized = imagecreatetruecolor(self::SIZE, self::SIZE);
        imagecopyresampled(
            $resized,
            $source,
            0, 0, 0, 0,
            self::SIZE, self::SIZE,
            imagesx($source), imagesy($source)
        );

        return $resized;
    }

    /**
     * Variance of the Laplacian. Higher values indicate a sharper image.
     */
    private function blurScore(\GdImage $image): float
    {
        $values = [];
        $w = imagesx($image);
        $h = imagesy($image);

        for ($y = 1; $y < $h - 1; $y++) {
            for ($x = 1; $x < $w - 1; $x++) {
                $center = $this->grayAt($image, $x, $y);
                $lap = -4 * $center
                    + $this->grayAt($image, $x - 1, $y)
                    + $this->grayAt($image, $x + 1, $y)
                    + $this->grayAt($image, $x, $y - 1)
                    + $this->grayAt($image, $x, $y + 1);
                $values[] = $lap;
            }
        }

        if ($values === []) {
            return 0.0;
        }

        $mean = array_sum($values) / count($values);
        $sum = 0.0;
        foreach ($values as $value) {
            $sum += ($value - $mean) ** 2;
        }

        return $sum / count($values);
    }

    private function grayAt(\GdImage $image, int $x, int $y): float
    {
        $rgb = imagecolorat($image, $x, $y);

        return 0.299 * (($rgb >> 16) & 0xFF) + 0.587 * (($rgb >> 8) & 0xFF) + 0.114 * ($rgb & 0xFF);
    }

    /**
     * @return array{white_ratio: float, mean_saturation: float}
     */
    private function visualStats(\GdImage $image): array
    {
        $white = 0;
        $saturation = 0.0;
        $count = 0;
        $w = imagesx($image);
        $h = imagesy($image);

        for ($y = 0; $y < $h; $y += 2) {
            for ($x = 0; $x < $w; $x += 2) {
                $rgb = imagecolorat($image, $x, $y);
                $r = ($rgb >> 16) & 0xFF;
                $g = ($rgb >> 8) & 0xFF;
                $b = $rgb & 0xFF;
                $max = max($r, $g, $b);
                $min = min($r, $g, $b);

                if ($min >= 232) {
                    $white++;
                }

                $saturation += $max <= 0 ? 0.0 : ($max - $min) / $max;
                $count++;
            }
        }

        return [
            'white_ratio' => $count > 0 ? $white / $count : 0.0,
            'mean_saturation' => $count > 0 ? $saturation / $count : 0.0,
        ];
    }

    private function brightness(\GdImage $image): float
    {
        $total = 0.0;
        $count = 0;
        $w = imagesx($image);
        $h = imagesy($image);

        for ($y = 0; $y < $h; $y += 2) {
            for ($x = 0; $x < $w; $x += 2) {
                $total += $this->grayAt($image, $x, $y);
                $count++;
            }
        }

        return $count > 0 ? $total / $count : 0.0;
    }

    /**
     * @param  array<string, mixed>  $meta
     * @return list<string>
     */
    private function quality(array $meta): array
    {
        $settings = (array) config('ai.leaf_detection', []);
        $flags = [];

        if (($meta['blur_score'] ?? 0) < (float) ($settings['blur_threshold'] ?? 18.0)) {
            $flags[] = 'blur';
        }

        if (($meta['brightness'] ?? 0) < (float) ($settings['brightness_min'] ?? 35.0)) {
            $flags[] = 'dark';
        }

        if (($meta['brightness'] ?? 0) > (float) ($settings['brightness_max'] ?? 235.0)) {
            $flags[] = 'bright';
        }

        if ($flags === []) {
            $flags[] = 'good';
        }

        return $flags;
    }
}
