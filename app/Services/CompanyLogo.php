<?php

namespace App\Services;

use App\Models\Company;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Company logo: any JPG, PNG or WebP becomes a small WebP on the public disk.
 * Re-encoding also drops everything in the file that is not the picture.
 */
class CompanyLogo
{
    public const DIR = 'logos';

    /** Longest side, px: sharp at the 96 px it is shown at. */
    private const SIDE = 400;

    private const TARGET_BYTES = 50 * 1024;

    /** Upload limits. Wide logos are low, so the minimum is small. 4000 px a side keeps the decoded picture inside PHP's memory limit. */
    public const RULES = ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:min_width=48,min_height=48,max_width=4000,max_height=4000'];

    /** False when the file cannot be read as a picture or saved. */
    public static function store(Company $company, UploadedFile $file): bool
    {
        $webp = self::shrink((string) $file->get());
        $path = self::DIR.'/'.Str::ulid().'.webp';

        if ($webp === null || ! Storage::disk('public')->put($path, $webp)) {
            return false;
        }

        $old = $company->logo;
        $company->update(['logo' => $path]);
        self::deleteFile($old);

        return true;
    }

    public static function remove(Company $company): void
    {
        $old = $company->logo;
        $company->update(['logo' => null]);
        self::deleteFile($old);
    }

    public static function deleteFile(?string $path): void
    {
        if ($path && str_starts_with($path, self::DIR.'/')) {
            Storage::disk('public')->delete($path);
        }
    }

    private static function shrink(string $bytes): ?string
    {
        $source = @imagecreatefromstring($bytes);
        if (! $source) {
            return null;
        }

        $scale = min(1, self::SIDE / max(imagesx($source), imagesy($source)));
        $width = max(1, (int) round(imagesx($source) * $scale));
        $height = max(1, (int) round(imagesy($source) * $scale));

        $image = imagecreatetruecolor($width, $height);
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagefill($image, 0, 0, imagecolorallocatealpha($image, 255, 255, 255, 127));
        imagecopyresampled($image, $source, 0, 0, 0, 0, $width, $height, imagesx($source), imagesy($source));

        // Logos fit at the first step; a photo may need a lower quality.
        foreach ([88, 75, 60, 45] as $quality) {
            ob_start();
            $ok = imagewebp($image, null, $quality);
            $webp = (string) ob_get_clean();

            if (! $ok || $webp === '') {
                return null;
            }
            if (strlen($webp) <= self::TARGET_BYTES) {
                break;
            }
        }

        return $webp;
    }
}
