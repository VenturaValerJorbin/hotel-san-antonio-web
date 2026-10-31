<?php

function recurso(string $ruta): string
{
    $archivo = public_path($ruta);
    return url($ruta) . (is_file($archivo) ? "?v=" . filemtime($archivo) : "");
}


function soles($valor): string
{
    return "S/ " . number_format((float) $valor, 2);
}

// Escribe una lista de pisos: [1] -> "Piso 1", [1, 3] -> "Pisos 1 y 3", [1, 2, 3] -> "Pisos 1, 2 y 3"
function textoPisos(array $pisos): string
{
    if (count($pisos) <= 1) {
        return $pisos ? "Piso " . $pisos[0] : "";
    }
    $ultimo = array_pop($pisos);
    return "Pisos " . implode(", ", $pisos) . " y " . $ultimo;
}

// Lee una fecha valida (Y-m-d) de la URL; si no es valida devuelve ""
function fechaGet(string $clave): string
{
    $valor = request()->query($clave, "");
    if (!is_string($valor)) return "";
    $fecha = DateTime::createFromFormat("!Y-m-d", $valor);
    return ($fecha && $fecha->format("Y-m-d") === $valor) ? $valor : "";
}

function fechaLarga(string $fecha): string
{
    return date("d/m/Y", strtotime($fecha));
}
