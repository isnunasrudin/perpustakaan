<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Pelanggaran aturan sirkulasi (batas pinjam, status eksemplar, denda, dsb).
 * Pesan sudah siap ditampilkan ke pengguna.
 */
class CirculationException extends RuntimeException {}
