<?php

namespace App\Http\Controllers;

use App\Support\AdSense;
use Illuminate\Http\Response;

class AdsTxtController extends Controller
{
    /**
     * Authorise Google to sell this site's ad inventory.
     */
    public function __invoke(): Response
    {
        return response(AdSense::adsTxt(), 200, ['Content-Type' => 'text/plain']);
    }
}
