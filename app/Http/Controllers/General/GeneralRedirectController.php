<?php

namespace App\Http\Controllers\General;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;

class GeneralRedirectController extends Controller
{
    public function toCommandVps(): RedirectResponse
    {
        return redirect()->away('http://31.58.231.46:8082/command/vps');
    }
}
