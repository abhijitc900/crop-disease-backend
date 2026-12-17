<?php

namespace App\Console\Commands;

use App\Services\AI\DiseasePredictionService;
use Illuminate\Console\Command;
use Throwable;

class BenchmarkModelCommand extends Command
{
    protected $signature = 'model:benchmark
        {path? : Folder with class sub-folders, or images + labels.csv}
        {--mode=leaf_crop : stretch, center_crop or leaf_crop}
        {--no-tta : Disable horizontal-flip test-time augmentation}
        {--json= : Write a JSON report to this path}
        {--limit=0 : Only test the first N images (0 = all)}';

    protected $description = 'Measure top-1/top-3 accuracy of the crop-disease model on a labelled folder';

    public function handle(DiseasePredictionService $prediction): int
    {
        $path = $this->argument('path') ?: storage_path('app/benchmark');
        $path = str_starts_with($path, '/') ? $path : base_path($path);

        if (! is_dir($path)) {
            $this->error("Benchmark folder not found: {$path}");
            $this->line('Create storage/app/benchmark/<ClassName>/*.jpg (folder names must match classes.json).');

            return self::FAILURE;
        }

        $samples = $this->samples($path);

        if ($samples === []) {
            $this->error('No labelled images found. Use class sub-folders or a labels.csv file.');

            return self::FAILURE;
        }

        $limit = (int) $this->option('limit');
        if ($limit > 0) {
            $samples = array_slice($samples, 0, $limit);
        }

        $mode = (string) $this->option('mode');
        $tta = ! $this->option('no-tta');

        $this->info(sprintf(
            'Testing %d images with mode=%s, TTA=%s',
            count($samples),
            $mode,
            $tta ? 'on' : 'off'
        ));

        $stats = [];
        $top1 = 0;
        $top3 = 0;
        $confidenceTotal = 0.0;
        $timeTotal = 0.0;
        $failures = [];

        foreach ($samples as $index => $sample) {
            $start = microtime(true);

            try {
                $result = $prediction->predictFile($sample['file'], [
                    'mode' => $mode,
                    'tta' => $tta,
                ]);
            } catch (Throwable $exception) {
                $failures[] = ['file' => $sample['file'], 'error' => $exception->getMessage()];

                continue;
            }

            $timeTotal += microtime(true) - $start;
            $confidenceTotal += $result['confidence'];

            $expected = $sample['class'];
            $isTop1 = $result['class'] === $expected;
            $isTop3 = in_array($expected, array_column($result['top_predictions'], 'class'), true);

            $top1 += $isTop1 ? 1 : 0;
            $top3 += $isTop3 ? 1 : 0;

            $stats[$expected] ??= ['total' => 0, 'top1' => 0, 'top3' => 0, 'confidence' => 0.0];
            $stats[$expected]['total']++;
            $stats[$expected]['top1'] += $isTop1 ? 1 : 0;
            $stats[$expected]['top3'] += $isTop3 ? 1 : 0;
            $stats[$expected]['confidence'] += $result['confidence'];

            if (($index + 1) % 10 === 0) {
                $this->line(sprintf('  processed %d/%d', $index + 1, count($samples)));
            }
        }

        $tested = max(1, count($samples) - count($failures));
        $rows = [];
        ksort($stats);

        foreach ($stats as $class => $stat) {
            $rows[] = [
                $class,
                $stat['total'],
                round(100 * $stat['top1'] / max(1, $stat['total']), 1).'%',
                round(100 * $stat['top3'] / max(1, $stat['total']), 1).'%',
                round($stat['confidence'] / max(1, $stat['total']), 1).'%',
            ];
        }

        $this->newLine();
        $this->table(['Class', 'Images', 'Top-1', 'Top-3', 'Avg confidence'], $rows);

        $report = [
            'path' => $path,
            'mode' => $mode,
            'tta' => $tta,
            'tested' => $tested,
            'failed' => $failures,
            'top1_accuracy' => round(100 * $top1 / $tested, 2),
            'top3_accuracy' => round(100 * $top3 / $tested, 2),
            'average_confidence' => round($confidenceTotal / $tested, 2),
            'average_ms' => round(1000 * $timeTotal / $tested, 1),
            'per_class' => $stats,
        ];

        $this->newLine();
        $this->info(sprintf('Top-1 accuracy: %.2f%%', $report['top1_accuracy']));
        $this->info(sprintf('Top-3 accuracy: %.2f%%', $report['top3_accuracy']));
        $this->info(sprintf('Average confidence: %.2f%%', $report['average_confidence']));
        $this->info(sprintf('Average inference: %.1f ms', $report['average_ms']));

        if ($failures !== []) {
            $this->warn(count($failures).' image(s) failed; see the JSON report.');
        }

        if ($json = $this->option('json')) {
            $jsonPath = str_starts_with($json, '/') ? $json : base_path($json);
            file_put_contents($jsonPath, json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
            $this->line("Report written to {$jsonPath}");
        }

        return self::SUCCESS;
    }

    /**
     * @return list<array{file: string, class: string}>
     */
    private function samples(string $path): array
    {
        $samples = [];
        $labelsFile = $path.'/labels.csv';

        if (is_file($labelsFile)) {
            $handle = fopen($labelsFile, 'r');
            if ($handle === false) {
                return [];
            }

            $rows = [];
            $firstRow = fgetcsv($handle);

            if ($firstRow !== false && count($firstRow) >= 2) {
                $headings = array_map(static fn ($value) => strtolower(trim((string) $value)), $firstRow);

                if (! in_array('filename', $headings, true) && ! in_array('class', $headings, true)) {
                    $rows[] = $firstRow;
                }
            }

            while (($row = fgetcsv($handle)) !== false) {
                $rows[] = $row;
            }

            fclose($handle);

            foreach ($rows as $row) {
                if (count($row) < 2) {
                    continue;
                }

                $filename = trim((string) $row[0]);
                $class = trim((string) $row[1]);
                $file = str_starts_with($filename, '/') ? $filename : $path.'/'.$filename;

                if (is_file($file)) {
                    $samples[] = ['file' => $file, 'class' => $class];
                }
            }

            return $samples;
        }

        foreach (scandir($path) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }

            $directory = $path.'/'.$entry;
            if (! is_dir($directory)) {
                continue;
            }

            foreach (glob($directory.'/*.{jpg,jpeg,png,webp,JPG,JPEG,PNG,WEBP}', GLOB_BRACE) ?: [] as $file) {
                $samples[] = ['file' => $file, 'class' => $entry];
            }
        }

        return $samples;
    }
}
