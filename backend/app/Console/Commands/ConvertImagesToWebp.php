<?php

namespace App\Console\Commands;

use App\Support\ImageStorage;
use Illuminate\Console\Command;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ConvertImagesToWebp extends Command
{
    protected $signature = 'images:convert-to-webp {--dry-run : List what would change without touching files or the database}';

    protected $description = 'Convert already uploaded photos, logos, slides and gallery images to WebP (photos are capped at 1600px)';

    /** @var array<string, string> table => column */
    private const TARGETS = [
        'students' => 'photo',
        'teachers' => 'photo',
        'school_settings' => 'logo',
        'sliders' => 'image',
        'galleries' => 'image',
    ];

    private const PHOTO_MAX_SIDE = 1600;

    private function exceeds(string $bytes, ?int $maxSide): bool
    {
        $size = $maxSide ? @getimagesizefromstring($bytes) : false;

        return $size !== false && max($size[0], $size[1]) > $maxSide;
    }

    public function handle(): int
    {
        $disk = Storage::disk('public');
        $dryRun = (bool) $this->option('dry-run');
        $converted = 0;
        $savedBytes = 0;

        foreach (self::TARGETS as $table => $column) {
            $rows = DB::table($table)->whereNotNull($column)->where($column, '!=', '')->get(['id', $column]);

            foreach ($rows as $row) {
                $path = $row->{$column};

                if (! $disk->exists($path)) {
                    continue;
                }

                $maxSide = $column === 'photo' ? self::PHOTO_MAX_SIDE : null;

                if (str_ends_with(strtolower($path), '.webp') && ! $this->exceeds($disk->get($path), $maxSide)) {
                    continue;
                }

                $before = $disk->size($path);

                if ($dryRun) {
                    $this->line("[dry-run] {$table}#{$row->id} {$path} (".number_format($before / 1024, 1).' KB)');
                    $converted++;

                    continue;
                }

                $tmp = tempnam(sys_get_temp_dir(), 'img');
                file_put_contents($tmp, $disk->get($path));
                $upload = new UploadedFile($tmp, basename($path), null, null, true);
                $new = ImageStorage::storeAsWebp($upload, trim(dirname($path), './') ?: 'photos', 'public', $maxSide);
                @unlink($tmp);

                if (! str_ends_with($new, '.webp')) {
                    $disk->delete($new);
                    $this->warn("Skipped {$table}#{$row->id}: {$path} could not be converted.");

                    continue;
                }

                DB::table($table)->where('id', $row->id)->update([$column => $new]);
                $disk->delete($path);
                $savedBytes += $before - $disk->size($new);
                $converted++;
                $this->line("{$table}#{$row->id}: {$path} -> {$new}");
            }
        }

        $this->info(($dryRun ? 'Would convert ' : 'Converted ')."{$converted} image(s)".($dryRun ? '.' : '; saved '.number_format($savedBytes / 1024, 1).' KB.'));

        return self::SUCCESS;
    }
}
