<?php

namespace App\Services;

use RuntimeException;

/** A PDF that cannot be used; the message is safe to show to the user. */
class PdfRejected extends RuntimeException {}
