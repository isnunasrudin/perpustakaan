<?php

namespace App\Services;

use App\Models\Book;
use App\Support\ConsoleProgress;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PharData;
use RuntimeException;
use Symfony\Component\Process\Process;

class SlimsCoverImporter
{
    /**
     * @return array{created: int, skipped: int, samples: array<int, array<string, mixed>>, missing: int, invalid: int, message?: string}
     */
    public function run(bool $write, ?int $limit = null, ?ConsoleProgress $progress = null): array
    {
        $result = ['created' => 0, 'skipped' => 0, 'samples' => [], 'missing' => 0, 'invalid' => 0];
        $archivePath = storage_path('app/private/docs.tar.gz');

        if (! is_file($archivePath)) {
            return [...$result, 'message' => 'Arsip sampul docs.tar.gz tidak tersedia.'];
        }

        $archive = new PharData($archivePath);
        $disk = Storage::disk('public');
        $archiveEntries = null;

        $query = Book::query()
            ->whereNotNull('slims_biblio_id')
            ->where(fn ($query) => $query->whereNull('cover_path')->orWhere('cover_path', ''))
            ->select(['id', 'slims_biblio_id'])
            ->when($limit !== null, fn ($query) => $query->limit($limit));

        $progress?->start('Impor sampul buku', min($limit ?? PHP_INT_MAX, $query->count()));

        $query->chunkById(200, function ($books) use ($progress, $archive, $archivePath, $disk, $write, &$result, &$archiveEntries): void {
            $images = DB::connection('slims')->table('biblio')
                ->whereIn('biblio_id', $books->pluck('slims_biblio_id'))
                ->pluck('image', 'biblio_id');

            foreach ($books as $book) {
                $name = (string) $images->get($book->slims_biblio_id);

                if (trim($name) === '') {
                    $result['skipped']++;

                    continue;
                }

                if ($name !== basename($name) || str_contains($name, '\\')) {
                    $result['missing']++;

                    continue;
                }

                $entry = 'docs/'.$name;

                if (isset($archive[$entry])) {
                    $file = $archive[$entry];

                    if (! $file->isFile() || $file->isLink()) {
                        $result['invalid']++;

                        continue;
                    }

                    $contents = $file->getContent();
                } else {
                    $contents = $this->findLegacyImage($archivePath, $name, $archiveEntries);

                    if ($contents === null) {
                        $result['missing']++;

                        continue;
                    }
                }

                $info = @getimagesizefromstring($contents);
                $extension = match ($info['mime'] ?? null) {
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png',
                    'image/gif' => 'gif',
                    'image/webp' => 'webp',
                    default => null,
                };

                if ($extension === null) {
                    $result['invalid']++;

                    continue;
                }

                $stem = preg_replace('/(?:\.(?:jpe?g|png|gif|webp))+$/i', '', $name);
                $slug = Str::limit(Str::slug($stem ?? $name), 120, '') ?: 'sampul';
                $path = 'covers/slims-'.$book->slims_biblio_id.'-'.$slug.'.'.$extension;

                if ($write) {
                    if (! $disk->put($path, $contents)) {
                        throw new RuntimeException('Gagal menyimpan sampul '.$path);
                    }

                    $updated = Book::query()->whereKey($book->id)
                        ->where(fn ($query) => $query->whereNull('cover_path')->orWhere('cover_path', ''))
                        ->update(['cover_path' => $path]);

                    if ($updated === 0) {
                        $result['skipped']++;

                        continue;
                    }
                }

                $result['created']++;

                if (count($result['samples']) < 3) {
                    $result['samples'][] = ['slims_biblio_id' => $book->slims_biblio_id, 'source' => $name, 'cover_path' => $path];
                }
            }

            $progress?->advance($books->count());
        });

        $progress?->finish();

        return $result;
    }

    /**
     * GNU tar long filenames may be unreadable by Phar. SLiMS also stores
     * truncated names in its 100-character image column.
     *
     * @param  array<int, string>|null  $entries
     */
    private function findLegacyImage(string $archivePath, string $name, ?array &$entries): ?string
    {
        if ($entries === null) {
            $listing = new Process(['tar', '-tf', $archivePath]);
            $listing->mustRun();
            $entries = array_values(array_filter(explode("\n", $listing->getOutput()), fn (string $entry): bool => preg_match('~^docs/[^/]+\.(?:jpe?g|png|gif|webp)$~i', $entry) === 1));
        }

        $expected = 'docs/'.$name;
        $matches = array_values(array_filter($entries, fn (string $entry): bool => strcasecmp($entry, $expected) === 0));

        if ($matches === [] && mb_strlen($name) === 100) {
            $matches = array_values(array_filter($entries, fn (string $entry): bool => str_starts_with($entry, $expected)));
        }

        if (count($matches) !== 1) {
            return null;
        }

        $process = new Process(['tar', '-xOf', $archivePath, '--', $matches[0]]);
        $process->mustRun();

        return $process->getOutput();
    }
}
