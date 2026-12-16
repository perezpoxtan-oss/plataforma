<?php

namespace App\Http\Controllers\Cuenta;

use App\Http\Controllers\Controller;
use App\Services\AppMovil\LectorNfcInstalado;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Mi cuenta → Lector NFC para computadora: descargar el programa puente de
 * Windows o Mac que trae la versión instalada de la plataforma. Con sesión y sin
 * permiso propio (como «App para tu celular»): es de la plataforma y no lleva
 * datos de ninguna empresa. Límite por cuenta. Ver docs/tecnico/puente-nfc.md.
 */
class LectorNfcController extends Controller
{
    public function __construct(private readonly LectorNfcInstalado $lector) {}

    public function descargar(string $sistema): BinaryFileResponse
    {
        $actual = $this->lector->actual();
        $archivo = $actual['sistemas'][$sistema] ?? null;
        abort_if($archivo === null, 404);

        // Seguridad: BinaryFileResponse se marca «public» por defecto
        return response()->download($archivo['ruta'], $this->lector->nombreDescarga($sistema, $actual['version']), [
            'Content-Type' => LectorNfcInstalado::SISTEMAS[$sistema][1],
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
            // Huella del archivo (RFC 9530); también se ve en Mi cuenta
            'Repr-Digest' => 'sha-256=:'.base64_encode((string) hex2bin($archivo['sha256'])).':',
        ])->setPrivate();
    }
}
