<?php

namespace App\Repositories;

class MensajeContacto extends Dao
{
    public function insertar(array $d): int { return \App\Models\MensajeContacto::create($d)->id; }

    // Filtros opcionales: asunto y leido (0/1)
    public function listar(array $filtros = []): array
    {
        $donde = [];
        $valores = [];
        if (($filtros["asunto"] ?? "") !== "") {
            $donde[] = "asunto = :asunto";
            $valores[":asunto"] = $filtros["asunto"];
        }
        if (($filtros["leido"] ?? "") !== "") {
            $donde[] = "leido = :leido";
            $valores[":leido"] = (int) $filtros["leido"];
        }
        $stmt = $this->conn->prepare(
            "SELECT * FROM mensaje_contacto"
            . ($donde ? " WHERE " . implode(" AND ", $donde) : "")
            . " ORDER BY leido ASC, created_at DESC"
        );
        $this->enlazar($stmt, $valores);
        $stmt->execute();
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    public function contarNoLeidos(): int { return \App\Models\MensajeContacto::where('leido',0)->count(); }

    public function marcarLeido(int $id): bool { return \App\Models\MensajeContacto::whereKey($id)->update(['leido'=>1]) > 0; }
}
