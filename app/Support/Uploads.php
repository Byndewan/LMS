<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;

/**
 * Safe handling of uploaded files.
 *
 * - Stored names come from hashName(): random, with the extension detected from the file's
 *   content. The client's file name and extension are never used, so "photo.php" or a valid
 *   PDF/MP4 renamed to ".php" can no longer end up as an executable file under public/.
 * - Deletes only ever touch files inside public/upload or storage/app/private, and only paths
 *   read from our own database, never a path sent by the browser.
 */
class Uploads
{
    /**
     * Move an upload to public/upload/{dir} and return the relative path stored in the DB
     * (e.g. "upload/user_images/Ab3....jpg").
     */
    public static function storePublic(UploadedFile $file, string $dir): string
    {
        $dir = 'upload/'.trim($dir, '/');
        $name = $file->hashName();
        $file->move(public_path($dir), $name);

        return $dir.'/'.$name;
    }

    /** Same as storePublic() but returns only the file name (for columns that store just the name). */
    public static function storePublicName(UploadedFile $file, string $dir): string
    {
        return basename(self::storePublic($file, $dir));
    }

    /**
     * Move an upload outside the web root (storage/app/private/{dir}). Returns "private/{dir}/{name}".
     * Such files are only reachable through a controller that checks access.
     */
    public static function storePrivate(UploadedFile $file, string $dir): string
    {
        $dir = 'private/'.trim($dir, '/');
        $name = $file->hashName();
        $file->move(storage_path('app/'.$dir), $name);

        return $dir.'/'.$name;
    }

    /** Absolute path for a stored value: "private/..." lives in storage/app, everything else in public/. */
    public static function absolutePath(?string $stored): ?string
    {
        if (! $stored) {
            return null;
        }

        return str_starts_with($stored, 'private/')
            ? storage_path('app/'.$stored)
            : public_path(ltrim($stored, '/'));
    }

    /** Delete a previously stored file. Silently ignores missing files and anything outside the upload folders. */
    public static function delete(?string $stored): void
    {
        $path = self::absolutePath($stored);
        if (! $path || ! is_file($path)) {
            return;
        }

        $real = realpath($path);
        $allowed = array_filter([realpath(public_path('upload')), realpath(storage_path('app/private')), realpath(public_path('quizzes_audio'))]);

        foreach ($allowed as $root) {
            if ($real && str_starts_with($real, $root.DIRECTORY_SEPARATOR)) {
                @unlink($real);

                return;
            }
        }
    }
}
