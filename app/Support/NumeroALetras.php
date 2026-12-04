<?php

namespace App\Support;

/**
 * Convierte enteros positivos (0..9999) a palabras en español (ej. 22 => "veintidós", 1 => "un").
 * Implementación en PHP puro sin depender de la extensión php-intl.
 */
class NumeroALetras
{
    private const UNIDADES = [
        0 => 'cero',
        1 => 'uno',
        2 => 'dos',
        3 => 'tres',
        4 => 'cuatro',
        5 => 'cinco',
        6 => 'seis',
        7 => 'siete',
        8 => 'ocho',
        9 => 'nueve',
    ];

    private const ESPECIALES = [
        10 => 'diez',
        11 => 'once',
        12 => 'doce',
        13 => 'trece',
        14 => 'catorce',
        15 => 'quince',
        16 => 'dieciséis',
        17 => 'diecisiete',
        18 => 'dieciocho',
        19 => 'diecinueve',
        20 => 'veinte',
        21 => 'veintiuno',
        22 => 'veintidós',
        23 => 'veintitrés',
        24 => 'veinticuatro',
        25 => 'veinticinco',
        26 => 'veintiséis',
        27 => 'veintisiete',
        28 => 'veintiocho',
        29 => 'veintinueve',
    ];

    private const DECENAS = [
        3 => 'treinta',
        4 => 'cuarenta',
        5 => 'cincuenta',
        6 => 'sesenta',
        7 => 'setenta',
        8 => 'ochenta',
        9 => 'noventa',
    ];

    private const CENTENAS = [
        1 => 'ciento',
        2 => 'doscientos',
        3 => 'trescientos',
        4 => 'cuatrocientos',
        5 => 'quinientos',
        6 => 'seiscientos',
        7 => 'setecientos',
        8 => 'ochocientos',
        9 => 'novecientos',
    ];

    /**
     * Convierte un entero a letras en español. Si $apocoparUno es true, "uno" al final se convierte en "un"
     * (útil antes de sustantivos masculinos: "un (1) equipo", "veintiún (21) equipos").
     */
    public static function convertir(int $numero, bool $apocoparUno = true): string
    {
        if ($numero < 0) {
            return (string) $numero;
        }

        if ($numero > 9999) {
            return (string) $numero;
        }

        $texto = self::convertirEntero($numero);

        if ($apocoparUno) {
            if ($texto === 'uno') {
                return 'un';
            }
            if (str_ends_with($texto, 'veintiuno')) {
                return substr($texto, 0, -9).'veintiún';
            }
            if (str_ends_with($texto, ' y uno')) {
                return substr($texto, 0, -6).' y un';
            }
        }

        return $texto;
    }

    private static function convertirEntero(int $n): string
    {
        if ($n < 10) {
            return self::UNIDADES[$n];
        }

        if ($n < 30) {
            return self::ESPECIALES[$n];
        }

        if ($n < 100) {
            $decena = intdiv($n, 10);
            $resto = $n % 10;

            return $resto === 0
                ? self::DECENAS[$decena]
                : self::DECENAS[$decena].' y '.self::UNIDADES[$resto];
        }

        if ($n === 100) {
            return 'cien';
        }

        if ($n < 1000) {
            $centena = intdiv($n, 100);
            $resto = $n % 100;

            return $resto === 0
                ? self::CENTENAS[$centena]
                : self::CENTENAS[$centena].' '.self::convertirEntero($resto);
        }

        $miles = intdiv($n, 1000);
        $resto = $n % 1000;
        $prefijo = $miles === 1 ? 'mil' : self::convertir($miles, true).' mil';

        return $resto === 0
            ? $prefijo
            : $prefijo.' '.self::convertirEntero($resto);
    }
}
