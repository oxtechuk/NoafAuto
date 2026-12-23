<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\BlogPost;
use App\Models\Brand;
use App\Models\Car;
use App\Models\CarImage;
use App\Models\HeroSlide;
use App\Models\HomeSection;
use App\Models\Offer;
use App\Models\Partner;
use App\Models\PromoBanner;
use App\Models\PromoCard;
use App\Models\Setting;
use App\Models\Testimonial;
use App\Services\Cache\BaseCacheService;
use App\Services\Cache\HomeCacheService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImageOptimizerService
{
    public const MAX_WIDTH = 1600;

    public const QUALITY = 80;

    /**
     * Store and optimize an uploaded image as WebP.
     *
     * @return string Path relative to disk
     */
    public function storeAsWebp(UploadedFile $file, string $directory = 'uploads', string $disk = 'public'): string
    {
        return $this->storeAndOptimize($file, $directory, [], $disk);
    }

    /**
     * Store and optimize an uploaded image with custom options.
     *
     * @param  array{maxWidth?: int, quality?: int}  $options
     */
    public function storeAndOptimize(UploadedFile $file, string $directory = 'uploads', array $options = [], string $disk = 'public'): string
    {
        $maxWidth = $options['maxWidth'] ?? self::MAX_WIDTH;
        $quality = $options['quality'] ?? self::QUALITY;

        $extension = strtolower($file->getClientOriginalExtension());
        $filename = Str::random(40).'.webp';
        $targetPath = trim($directory, '/').'/'.$filename;

        // If GD extension is not available or SVG, fallback to standard store
        if (! function_exists('imagecreatefromstring') || $extension === 'svg') {
            return $file->store($directory, $disk);
        }

        $imageContent = file_get_contents($file->getRealPath());
        if ($imageContent === false) {
            return $file->store($directory, $disk);
        }

        $optimizedWebp = $this->convertToWebp($imageContent, $maxWidth, $quality);

        if ($optimizedWebp === null) {
            return $file->store($directory, $disk);
        }

        Storage::disk($disk)->put($targetPath, $optimizedWebp);

        return $targetPath;
    }

    /**
     * Convert binary image data to WebP with max dimensions and quality.
     */
    public function convertToWebp(string $binaryData, int $maxWidth = self::MAX_WIDTH, int $quality = self::QUALITY): ?string
    {
        $image = @imagecreatefromstring($binaryData);
        if (! $image) {
            return null;
        }

        // Handle transparency
        imagepalettetotruecolor($image);
        imagealphablending($image, true);
        imagesavealpha($image, true);

        $width = imagesx($image);
        $height = imagesy($image);

        if ($width > $maxWidth) {
            $newWidth = $maxWidth;
            $newHeight = (int) round(($height / $width) * $newWidth);

            $resized = imagecreatetruecolor($newWidth, $newHeight);
            imagealphablending($resized, false);
            imagesavealpha($resized, true);

            imagecopyresampled($resized, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
            imagedestroy($image);
            $image = $resized;
        }

        ob_start();
        $success = imagewebp($image, null, $quality);
        $result = ob_get_clean();
        imagedestroy($image);

        return ($success && $result) ? $result : null;
    }

    /**
     * Get statistics about non-WebP images (jpg, jpeg, png) on the public disk.
     *
     * @return array{count: int, total_bytes: int, total_mb: float, gd_supported: bool}
     */
    public function getUnoptimizedStats(int $minSizeKb = 0): array
    {
        $disk = Storage::disk('public');
        $minSizeBytes = max(0, $minSizeKb) * 1024;
        $count = 0;
        $totalBytes = 0;

        foreach ($disk->allFiles() as $file) {
            if (str_starts_with($file, 'backup_originals/')) {
                continue;
            }

            $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
            if (! in_array($ext, ['png', 'jpg', 'jpeg'], true)) {
                continue;
            }

            $size = $disk->size($file);
            if ($size < $minSizeBytes) {
                continue;
            }

            $count++;
            $totalBytes += $size;
        }

        return [
            'count' => $count,
            'total_bytes' => $totalBytes,
            'total_mb' => round($totalBytes / (1024 * 1024), 2),
            'gd_supported' => function_exists('imagecreatefromstring') && function_exists('imagewebp'),
        ];
    }

    /**
     * Convert existing JPG/PNG images on the public disk to WebP and update DB references.
     *
     * @return array{scanned: int, converted: int, skipped: int, failed: int, original_bytes: int, new_bytes: int, saved_bytes: int, saved_mb: float, saved_percent: float}
     */
    public function optimizeExistingToWebp(int $minSizeKb = 0, int $maxWidth = self::MAX_WIDTH, int $quality = self::QUALITY): array
    {
        $disk = Storage::disk('public');
        $minSizeBytes = max(0, $minSizeKb) * 1024;

        $scanned = 0;
        $converted = 0;
        $skipped = 0;
        $failed = 0;
        $originalBytes = 0;
        $newBytes = 0;
        $savedBytes = 0;

        foreach ($disk->allFiles() as $file) {
            if (str_starts_with($file, 'backup_originals/')) {
                continue;
            }

            $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
            if (! in_array($ext, ['png', 'jpg', 'jpeg'], true)) {
                continue;
            }

            $size = $disk->size($file);
            if ($size < $minSizeBytes) {
                continue;
            }

            $scanned++;
            $originalBytes += $size;

            $content = $disk->get($file);
            if ($content === null) {
                $failed++;
                $newBytes += $size;

                continue;
            }

            $webpContent = $this->convertToWebp($content, $maxWidth, $quality);
            if ($webpContent === null) {
                $failed++;
                $newBytes += $size;

                continue;
            }

            $webpSize = strlen($webpContent);
            if ($webpSize >= $size) {
                $skipped++;
                $newBytes += $size;

                continue;
            }

            $disk->put('backup_originals/'.$file, $content);

            $newPath = (string) preg_replace('/\.(png|jpe?g)$/i', '.webp', $file);
            $disk->put($newPath, $webpContent);

            $this->updateDatabaseReferences($file, $newPath);

            if ($newPath !== $file) {
                $disk->delete($file);
            }

            $newBytes += $webpSize;
            $savedBytes += ($size - $webpSize);
            $converted++;
        }

        if ($converted > 0) {
            Cache::forget('crm_settings_all');
            Cache::forget('offers.data');
            Cache::forget('blog.hero');
            app(BaseCacheService::class)->forgetSettings();
            app(BaseCacheService::class)->forgetHeroSlides();
            app(HomeCacheService::class)->forgetHome();
        }

        $savedPercent = $originalBytes > 0 ? round(($savedBytes / $originalBytes) * 100, 1) : 0.0;

        return [
            'scanned' => $scanned,
            'converted' => $converted,
            'skipped' => $skipped,
            'failed' => $failed,
            'original_bytes' => $originalBytes,
            'new_bytes' => $newBytes,
            'saved_bytes' => $savedBytes,
            'saved_mb' => round($savedBytes / (1024 * 1024), 2),
            'saved_percent' => $savedPercent,
        ];
    }

    protected function updateDatabaseReferences(string $oldPath, string $newPath): void
    {
        HomeSection::where('image', $oldPath)->update(['image' => $newPath]);
        HomeSection::where('background_image', $oldPath)->update(['background_image' => $newPath]);

        HeroSlide::where('image_desktop', $oldPath)->update(['image_desktop' => $newPath]);
        HeroSlide::where('image_mobile', $oldPath)->update(['image_mobile' => $newPath]);

        Car::where('thumbnail', $oldPath)->update(['thumbnail' => $newPath]);
        CarImage::where('image_path', $oldPath)->update(['image_path' => $newPath]);

        PromoBanner::where('image', $oldPath)->update(['image' => $newPath]);
        PromoCard::where('image', $oldPath)->update(['image' => $newPath]);

        Brand::where('logo', $oldPath)->update(['logo' => $newPath]);
        BlogPost::where('thumbnail', $oldPath)->update(['thumbnail' => $newPath]);
        Offer::where('image', $oldPath)->update(['image' => $newPath]);
        Partner::where('logo', $oldPath)->update(['logo' => $newPath]);
        Testimonial::where('image', $oldPath)->update(['image' => $newPath]);
        Testimonial::where('review_image', $oldPath)->update(['review_image' => $newPath]);

        // Update JSON setting values that reference this path (handles JSON-escaped slashes reliably on MySQL and SQLite).
        foreach (Setting::all() as $setting) {
            $replaced = $this->replacePathRecursively($setting->value, $oldPath, $newPath);
            if ($replaced !== $setting->value) {
                $setting->value = $replaced;
                $setting->save();
            }
        }
    }

    private function replacePathRecursively(mixed $value, string $oldPath, string $newPath): mixed
    {
        if (is_string($value)) {
            return $value === $oldPath ? $newPath : $value;
        }

        if (is_array($value)) {
            foreach ($value as $key => $item) {
                $value[$key] = $this->replacePathRecursively($item, $oldPath, $newPath);
            }
        }

        return $value;
    }
}
