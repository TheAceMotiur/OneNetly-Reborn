<?php

namespace App\Http\Controllers;

use App\Services\ServiceStatus;
use Inertia\Inertia;
use Inertia\Response;

class StatusController extends Controller
{
    /**
     * Show the public service status page.
     */
    public function __invoke(ServiceStatus $status): Response
    {
        return Inertia::render('Status', $status->check());
    }
}
