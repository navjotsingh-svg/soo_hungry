<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Messaging\ChatFlowGuide;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ChatFlowController extends StaffController
{
    public function index(Request $request, ChatFlowGuide $flows): View
    {
        $merchant = $this->merchant($request);

        return view('flows.index', [
            'services' => $flows->services($merchant),
            'items' => $flows->menuItems($merchant),
        ]);
    }
}
