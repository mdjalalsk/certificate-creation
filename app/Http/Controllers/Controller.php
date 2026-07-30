<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

/**
 * Base controller. Provides $this->authorize() (backed by AuthorizesRequests)
 * so every controller can gate actions against a Policy without extra setup.
 */
abstract class Controller
{
    use AuthorizesRequests;
}
