<?php

namespace App\Services\AppMovil;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * El lector NFC para computadora (programa puente de Windows y Mac) que trae la
 * versión instalada de la plataforma (Mi cuenta → Lector NFC para computadora).
 * Lo compila la CI (.github/workflows/puente-nfc.yml), viaja dentro del paquete
 * del servidor y desplegar.sh lo copia a una carpeta NO pública
 * (config app_movil.lector_nfc_carpeta):
 *   lector-nfc.json                    versión, fecha y por sistema: sha256 y tamaño
 *   lector-nfc-windows-<sha256>.exe    Windows
 *   lector-nfc-mac-<sha256>.zip        Mac (app universal)
 * Cada sistema se ofrece solo si su archivo existe con ese tamaño. La ruta del
 * archivo se arma con el sistema y su sha256, nunca con un nombre del JSON.
 * Es de la plataforma: no lleva datos de ninguna empresa. Ver docs/tecnico/puente-nfc.md.
 */
class LectorNfcInstalado
{
    /** sistema => [extensión, tipo de contenido] */
    public const SISTEMAS = [
        'windows' => ['exe', 'application/vnd.microsoft.portable-executable'],
        'mac' => ['zip', 'application/zip'],
    ];

    /**
     * Datos de la versión disponible, o null si esta versión no trae el lector NFC
     * (o lo instalado no cuadra). En «sistemas» solo van los que tienen archivo.
     *
     * @return array{version: string, fecha: Carbon|null, instalado_en: Carbon|null, sistemas: array<string, array{sha256: string, tamano: int, ruta: string}>}|null
     */
    public function actual(): ?array
    {
        $carpeta = rtrim((string) config('app_movil.lector_nfc_carpeta'), '/');
        $archivo = $carpeta.'/lector-nfc.json';
        if (! is_file($archivo)) {
            return null;
        }
        $j = json_decode((string) @file_get_contents($archivo), true);
        if (! is_array($j) || ! is_string($j['version'] ?? null) || ! preg_match('/^[A-Za-z0-9._-]{1,40}$/', $j['version'])
            || ! is_array($j['archivos'] ?? null)) {
            Log::warning('Lector NFC: lector-nfc.json no es válido; Mi cuenta dice que no está disponible.');

            return null;
        }
        $sistemas = [];
        foreach (self::SISTEMAS as $sistema => [$extension]) {
            $a = $j['archivos'][$sistema] ?? null;
            if (! is_array($a) || ! is_string($a['sha256'] ?? null) || ! preg_match('/^[0-9a-f]{64}$/', $a['sha256'])
                || ! is_int($a['tamano'] ?? null) || $a['tamano'] <= 0) {
                continue;
            }
            $ruta = "{$carpeta}/lector-nfc-{$sistema}-{$a['sha256']}.{$extension}";
            clearstatcache(true, $ruta);
            if (! is_file($ruta) || filesize($ruta) !== $a['tamano']) {
                Log::warning("Lector NFC: falta el archivo de {$sistema} o su tamaño no coincide.");

                continue;
            }
            $sistemas[$sistema] = ['sha256' => $a['sha256'], 'tamano' => $a['tamano'], 'ruta' => $ruta];
        }
        if ($sistemas === []) {
            return null;
        }

        return [
            'version' => $j['version'],
            'fecha' => $this->fecha($j['fecha'] ?? null),
            'instalado_en' => $this->fecha($j['instalado_en'] ?? null),
            'sistemas' => $sistemas,
        ];
    }

    /** Nombre con el que se guarda: smart-centinel-lector-nfc-<sistema>-<versión>.<ext> */
    public function nombreDescarga(string $sistema, string $version): string
    {
        return 'smart-centinel-lector-nfc-'.$sistema.'-'.$version.'.'.self::SISTEMAS[$sistema][0];
    }

    private function fecha(mixed $valor): ?Carbon
    {
        try {
            return is_string($valor) ? Carbon::parse($valor) : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
