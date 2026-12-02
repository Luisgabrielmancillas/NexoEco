<?php

namespace App\Http\Controllers;

class TipoUsuarioController extends Controller
{
    /** Legacy role URLs are deliberately disabled, including for administrators. */
    public function callAction($method, $parameters)
    {
        abort(403, 'Los roles del sistema son fijos y no se administran desde el panel.');
    }
}
