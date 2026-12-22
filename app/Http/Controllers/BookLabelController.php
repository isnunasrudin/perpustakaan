<?php

namespace App\Http\Controllers;

use App\Enums\CopyStatus;
use App\Models\Book;
use Inertia\Inertia;
use Inertia\Response;
use Picqer\Barcode\BarcodeGeneratorSVG;
use Throwable;

class BookLabelController extends Controller
{
    /**
     * Halaman cetak label barcode per kelompok eksemplar satu judul.
     */
    public function show(Book $book): Response
    {
        $book->load('category');

        $generator = new BarcodeGeneratorSVG;

        $labels = $book->copies()
            ->where('status', '!=', CopyStatus::Dihapus->value)
            ->orderBy('inventory_code')
            ->paginate(120)
            ->withQueryString()
            ->through(fn ($copy): array => [
                'id' => $copy->id,
                'code' => $copy->inventory_code,
                'shelf' => $copy->shelf_location,
                'barcode' => $this->barcode($generator, $copy->inventory_code),
            ]);

        return Inertia::render('Print/Labels', [
            'book' => [
                ...$book->only(['id', 'title', 'author', 'call_number', 'gmd']),
                'gmd_label' => $book->gmd_label,
            ],
            'category' => $book->category?->only(['id', 'code', 'name']),
            'labels' => $labels,
        ]);
    }

    private function barcode(BarcodeGeneratorSVG $generator, string $code): ?string
    {
        try {
            return $generator->getBarcode($code, BarcodeGeneratorSVG::TYPE_CODE_128, 2, 40);
        } catch (Throwable) {
            return null;
        }
    }
}
