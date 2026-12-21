<?php

namespace App\Services;

use App\Models\Book;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class SubjectSuggestionService
{
    private const STOP_WORDS = [
        'adalah', 'agar', 'akan', 'antara', 'atau', 'bagi', 'bahwa', 'buku', 'cara', 'dalam', 'dan',
        'dasar', 'dari', 'dengan', 'dia', 'edisi', 'ini', 'itu', 'jadi', 'juga', 'kelas', 'kita', 'melalui', 'mengenal',
        'menjadi', 'mereka', 'modern', 'mudah', 'oleh', 'pada', 'panduan', 'para', 'praktis', 'sebagai', 'sebuah',
        'seri', 'siswa', 'tentang', 'terhadap', 'untuk', 'yang', 'the', 'and', 'for', 'with', 'from', 'this',
    ];

    public function __construct(private readonly DdcCatalog $catalog, private readonly DdcClassification $ddc) {}

    /**
     * @return array<int, array{subject: string, source: string}>
     */
    public function suggest(string $title, string $synopsis, string $ddcCode, string $isbn): array
    {
        $titleWords = $this->words($title);
        $textWords = array_values(array_unique([...$titleWords, ...$this->words($synopsis)]));
        $isbn = $this->isbn($isbn);
        $ddcCode = strtoupper(trim($ddcCode));
        $validDdc = $this->ddc->isValid($ddcCode);
        $suggestions = [];

        if (trim($title) !== '' || $textWords !== [] || $isbn !== '') {
            $books = Book::query()->select(['id', 'title', 'isbn', 'ddc_code', 'subjects'])
                ->whereNotNull('subjects')->where('subjects', '!=', '[]')
                ->where(function (Builder $query) use ($title, $textWords, $isbn): void {
                    if (trim($title) !== '') {
                        $query->orWhereRaw('lower(title) = ?', [mb_strtolower(trim($title))]);
                    }
                    if ($isbn !== '') {
                        $query->orWhereRaw("replace(replace(replace(upper(isbn), '-', ''), ' ', ''), '.', '') = ?", [$isbn]);
                    }
                    foreach (array_slice($textWords, 0, 16) as $word) {
                        $query->orWhereLike('title', '%'.$word.'%')->orWhereLike('subjects', '%'.$word.'%');
                    }
                })
                ->orderBy('id')->cursor();

            foreach ($books as $book) {
                $exactIsbn = $isbn !== '' && $isbn === $this->isbn((string) $book->isbn);
                $exactTitle = trim($title) !== '' && $this->normalize($title) === $this->normalize($book->title);
                $titleOverlap = count(array_intersect($titleWords, $this->words($book->title)));
                $sameDdc = $validDdc && $ddcCode === $book->ddc_code;
                foreach ($book->subjects ?? [] as $subject) {
                    if (! is_string($subject)) {
                        continue;
                    }
                    $subjectWords = $this->words($subject);
                    $matchesText = $subjectWords !== [] && count(array_intersect($subjectWords, $textWords)) === count($subjectWords);

                    if ($exactIsbn || $exactTitle) {
                        $this->offer($suggestions, $subject, $exactIsbn ? 'ISBN katalog' : 'Judul katalog', $exactIsbn ? 100 : 90);
                    } elseif ($matchesText) {
                        $this->offer($suggestions, $subject, 'Topik katalog', 60 + min($titleOverlap, 5) + ($sameDdc ? 8 : 0));
                    } elseif ($sameDdc && $titleOverlap >= 2) {
                        $this->offer($suggestions, $subject, 'Buku sejenis', 35 + min($titleOverlap, 5));
                    }
                }
            }
        }

        if ($validDdc && ($label = $this->catalog->subjectLabel($ddcCode)) !== null) {
            $this->offer($suggestions, $label, 'DDC', 45);
        }

        if (count($suggestions) < 5) {
            foreach (array_slice($titleWords, 0, 4) as $word) {
                $this->offer($suggestions, Str::ucfirst($word), 'Kata kunci judul', 10);
            }
        }

        uasort($suggestions, fn (array $left, array $right): int => ($right['score'] <=> $left['score']) ?: strcmp($left['subject'], $right['subject']));

        return array_values(array_map(fn (array $suggestion): array => [
            'subject' => $suggestion['subject'],
            'source' => $suggestion['source'],
        ], array_slice($suggestions, 0, 8)));
    }

    /** @param array<string, array{subject: string, source: string, score: int}> $suggestions */
    private function offer(array &$suggestions, string $subject, string $source, int $score): void
    {
        $subject = trim($subject);
        if (mb_strlen($subject) < 2 || mb_strlen($subject) > 150 || str_contains($subject, ';')) {
            return;
        }
        $key = $this->normalize($subject);
        if ($key === '' || ($suggestions[$key]['score'] ?? 0) >= $score) {
            return;
        }

        $suggestions[$key] = ['subject' => $subject, 'source' => $source, 'score' => $score];
    }

    /** @return array<int, string> */
    private function words(string $value): array
    {
        $words = explode(' ', $this->normalize($value));

        return array_values(array_unique(array_filter($words, fn (string $word): bool => mb_strlen($word) >= 3 && ! in_array($word, self::STOP_WORDS, true) && preg_match('/\p{L}/u', $word) === 1)));
    }

    private function normalize(string $value): string
    {
        return trim((string) preg_replace('/[^\p{L}\p{N}]+/u', ' ', mb_strtolower($value)));
    }

    private function isbn(string $value): string
    {
        $clean = strtoupper((string) preg_replace('/[^0-9xX]/', '', $value));

        return preg_match('/^(?:\d{9}[\dX]|\d{13})$/D', $clean) === 1 ? $clean : '';
    }
}
