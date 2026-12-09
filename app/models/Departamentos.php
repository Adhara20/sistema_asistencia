
<?php

class Departamentos
{
    private PDO $db;

    // Conectar a la bd
    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function obtenerTodos(): array
    {
        // Llamar rocedure
        $sql = "CALL obtener_departamentos()";
        // Preparar
        $stmt = $this->db->prepare($sql);
        // Ejecutar
        $stmt->execute();
        // Meter en un arreglo asociativo
        $departamentos = $stmt->fetchAll(PDO::FETCH_ASSOC);
        // Cerrar ejecución
        $stmt->closeCursor();
        // Regresar arreglo con datos
        return $departamentos;
    }
}
