<?php

declare(strict_types=1);

/**
 * NOX Core
 * Purpose: Shows that the application is running.
 */

namespace Nox\Core\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\ResponseInterface;
use Throwable;

class StatusController extends Controller
{
    /**
     * To show the start page until the sign-in module is built
     */
    public function Index(): string
    {
        return view('Nox\Core\Views\start');
    }

    /**
     * To answer monitoring tools without revealing details
     */
    public function Health(): ResponseInterface
    {
        // To check that the database answers
        try
        {
            $isHealthy = db_connect()->query('SELECT 1') !== false;
        }
        catch (Throwable $exception)
        {
            log_message('error', 'Health check failed: {message}', ['message' => $exception->getMessage()]);
            $isHealthy = false;
        }

        return $this->response->setStatusCode($isHealthy ? 200 : 503)->setJSON(['status' => $isHealthy ? 'ok' : 'unavailable']);
    }
}
