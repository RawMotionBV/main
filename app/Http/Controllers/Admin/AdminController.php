<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

abstract class AdminController extends Controller
{
    use AuthorizesRequests;

    protected function authorizeAdmin(string $permission): void
    {
        $this->authorize($permission);
    }
}
