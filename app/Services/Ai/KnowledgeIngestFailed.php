<?php

namespace App\Services\Ai;

use RuntimeException;

/**
 * A knowledge source could not be read, so the owner sees why.
 */
class KnowledgeIngestFailed extends RuntimeException {}
