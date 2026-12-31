<?php

namespace App\Services\Import;

use RuntimeException;

/** Fichier inexploitable dans son ensemble (par opposition à une ligne invalide). */
class ImportFileException extends RuntimeException {}
