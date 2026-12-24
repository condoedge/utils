<?php

namespace Condoedge\Utils\Http\Controllers;

use Illuminate\Http\Request;

class LazyComponentController extends LazyComponentBaseController
{
    public function execute(Request $request)
    {
        return $this->renderLazyPayload($request->all());
    }
}
