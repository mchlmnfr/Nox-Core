<?php

declare(strict_types=1);

/**
 * NOX Core
 * Purpose: Adds the reference shown on error pages to every log line.
 */

namespace Nox\Core\Foundation\Logging;

use CodeIgniter\Log\Handlers\FileHandler;

class ReferenceFileHandler extends FileHandler
{
    /**
     * To write one message with its reference
     *
     * @param string $level
     * @param string $message
     */
    public function handle($level, $message): bool
    {
        return parent::handle($level, '[' . service('requestContext')->GetRequestId() . '] ' . $message);
    }
}
