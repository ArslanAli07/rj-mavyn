<?php

namespace App\Console\Commands;

use App\Models\Product;
use Illuminate\Console\Command;
use RuntimeException;

/**
 * Copies retouched studio photos (one folder per SKU: feature.jpg, gallery-N.jpg) over the catalogue's bundled
 * product photos, resized for the web, and records which SKUs now carry them in database/data/optimized-photos.json.
 * That list drives catalog:rank-products, so ranking can be re-run on any server without the source folder.
 */
class ImportOptimizedPhotosCommand extends Command
{
    public const LIST = 'data/optimized-photos.json';

    protected $signature = 'catalog:import-optimized-photos {source : Folder containing <SKU>/feature.jpg folders (searched recursively)}
        {--max=1000 : Longest edge in pixels} {--quality=82 : JPEG quality} {--dry-run : Report without writing}';

    protected $description = 'Replace bundled product photos with retouched versions and record the SKUs for ranking';

    public function handle(): int
    {
        $source = rtrim((string) $this->argument('source'), '/');
        if (! is_dir($source)) {
            $this->error("Not a folder: {$source}");

            return self::FAILURE;
        }
        $products = Product::query()->whereNotNull('sku')->pluck('id', 'sku');
        $max = max(200, (int) $this->option('max'));
        $quality = min(95, max(50, (int) $this->option('quality')));
        $dry = (bool) $this->option('dry-run');

        $recorded = [];
        $copied = $skipped = 0;
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($source, \FilesystemIterator::SKIP_DOTS)) as $file) {
            if ($file->getFilename() !== 'feature.jpg' && $file->getFilename() !== 'feature.png') {
                continue;
            }
            $folder = $file->getPath();
            $sku = basename($folder);
            if (! $products->has($sku)) {
                $this->warn("Skipped {$sku}: no product with this SKU");
                $skipped++;

                continue;
            }
            $target = public_path('images/products/'.$sku);
            $images = 0;
            foreach (glob($folder.'/*.{jpg,jpeg,png}', GLOB_BRACE) as $path) {
                $name = basename($path);
                if (! preg_match('/^(feature|gallery-\d+)\.(jpe?g|png)$/i', $name)) {
                    continue;
                }
                $images++;
                if (! $dry) {
                    is_dir($target) || mkdir($target, 0775, true);
                    $this->resize($path, $target.'/'.$name, $max, $quality);
                    $copied++;
                }
            }
            $recorded[$sku] = ['images' => $images, 'category' => trim(str_replace($source, '', dirname($folder, 2)), '/')];
        }

        ksort($recorded);
        if (! $dry) {
            $list = database_path(self::LIST);
            is_dir(dirname($list)) || mkdir(dirname($list), 0775, true);
            $existing = is_file($list) ? json_decode(file_get_contents($list), true, 512, JSON_THROW_ON_ERROR) : [];
            file_put_contents($list, json_encode($recorded + $existing, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n");
        }
        $this->info(sprintf('%d products, %d images %s, %d skipped.', count($recorded), $copied, $dry ? '(dry run)' : 'written', $skipped));

        return self::SUCCESS;
    }

    private function resize(string $from, string $to, int $max, int $quality): void
    {
        // Decode by content: some exports carry a .jpg name on PNG data.
        $image = @imagecreatefromstring((string) file_get_contents($from));
        if (! $image) {
            throw new RuntimeException("Unreadable image: {$from}");
        }
        [$width, $height] = [imagesx($image), imagesy($image)];
        $scale = min(1, $max / max($width, $height));
        [$w, $h] = [(int) round($width * $scale), (int) round($height * $scale)];
        $canvas = imagecreatetruecolor($w, $h);
        $png = str_ends_with(strtolower($to), '.png');
        if ($png) {
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            imagefill($canvas, 0, 0, imagecolorallocatealpha($canvas, 0, 0, 0, 127));
        } else {
            imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255)); // flatten any transparency
        }
        imagecopyresampled($canvas, $image, 0, 0, 0, 0, $w, $h, $width, $height);
        imagedestroy($image);
        if ($png) {
            imagepng($canvas, $to, 8);
        } else {
            imageinterlace($canvas, true);
            imagejpeg($canvas, $to, $quality);
        }
        imagedestroy($canvas);
    }
}
