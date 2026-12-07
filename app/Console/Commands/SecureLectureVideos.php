<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * One-off: move files uploaded before the security fix out of public/ (where
 * anyone could download them by URL) into storage/app/private, and update the
 * database. Covers lecture videos (paid content) and instructor CVs (personal data),
 * plus leftover files in those folders that no row points to any more.
 * Run once per environment:
 *
 *   php artisan lms:secure-private-files --dry-run
 *   php artisan lms:secure-private-files
 */
class SecureLectureVideos extends Command
{
    protected $signature = 'lms:secure-private-files {--dry-run : Only list what would be moved}';

    protected $aliases = ['lms:secure-lecture-videos'];

    protected $description = 'Move uploaded lecture videos and instructor CVs from public/ to private storage';

    /** table => [column, private sub-folder] */
    private const TARGETS = [
        'course_lectures' => ['video', 'lecture_videos'],
        'instructor_profiles' => ['curriculum_vitae', 'cv'],
    ];

    /**
     * Old public upload folders => private folder for files no row points to any more
     * (e.g. CVs of deleted applicants). They are moved, not deleted: an admin decides.
     */
    private const LEFTOVER_DIRS = [
        'upload/cv' => 'cv/unreferenced',
        'upload/lecture_videos' => 'lecture_videos/unreferenced',
    ];

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $moved = $missing = 0;

        foreach (self::TARGETS as $table => [$column, $folder]) {
            $target = storage_path('app/private/'.$folder);

            $rows = DB::table($table)
                ->whereNotNull($column)
                ->where($column, '!=', '')
                ->where($column, 'not like', 'private/%')
                ->get(['id', $column]);

            if ($rows->isNotEmpty() && ! $dryRun) {
                File::ensureDirectoryExists($target);
            }

            foreach ($rows as $row) {
                $current = $row->{$column};
                $source = public_path(ltrim($current, '/'));

                if (! is_file($source)) {
                    $this->warn("{$table} #{$row->id}: file not found ({$current}), skipped.");
                    $missing++;
                    continue;
                }

                $extension = strtolower(pathinfo($source, PATHINFO_EXTENSION)) ?: 'bin';
                $newName = Str::random(40).'.'.$extension;
                $newValue = 'private/'.$folder.'/'.$newName;

                $this->line(($dryRun ? '[dry-run] ' : '')."{$table} #{$row->id}: {$current} -> {$newValue}");

                if (! $dryRun) {
                    File::move($source, $target.DIRECTORY_SEPARATOR.$newName);
                    DB::table($table)->where('id', $row->id)->update([$column => $newValue]);
                }
                $moved++;
            }
        }

        $moved += $this->moveLeftovers($dryRun);

        if ($moved === 0 && $missing === 0) {
            $this->info('Nothing to move: all files are already private.');

            return self::SUCCESS;
        }

        $this->info(($dryRun ? 'Would move' : 'Moved')." {$moved} file(s); {$missing} missing.");

        return self::SUCCESS;
    }

    private function moveLeftovers(bool $dryRun): int
    {
        // Files still referenced from public/ (only in a dry run: otherwise they were just moved).
        $referenced = [];
        foreach (self::TARGETS as $table => [$column]) {
            foreach (DB::table($table)->whereNotNull($column)->pluck($column) as $value) {
                $referenced[ltrim((string) $value, '/')] = true;
            }
        }

        $moved = 0;
        foreach (self::LEFTOVER_DIRS as $publicDir => $folder) {
            $source = public_path($publicDir);
            if (! is_dir($source)) {
                continue;
            }
            foreach (File::files($source) as $file) {
                $relative = $publicDir.'/'.$file->getFilename();
                if (isset($referenced[$relative])) {
                    continue;
                }
                $this->line(($dryRun ? '[dry-run] ' : '')."unreferenced: {$relative} -> private/{$folder}/");
                if (! $dryRun) {
                    $target = storage_path('app/private/'.$folder);
                    File::ensureDirectoryExists($target);
                    File::move($file->getPathname(), $target.DIRECTORY_SEPARATOR.$file->getFilename());
                }
                $moved++;
            }
        }

        return $moved;
    }
}
