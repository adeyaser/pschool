<?php

namespace App\Exceptions;

use RuntimeException;

/** Pengguna terautentikasi tetapi tidak berhak atas sumber daya. Dipetakan ke HTTP 403. */
class AccessDenied extends RuntimeException
{
}
