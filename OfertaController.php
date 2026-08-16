<?php
class OfertaController {
    private $conn;

    public function __construct($db) {
        $this->conn = $db;
    }

    // 1. Crear Oferta
    public function crearOferta($data) {
        // Validación de entradas JSON 
        if (empty($data->titulo) || empty($data->descripcion)) {
            http_response_code(400); // Bad Request
            echo json_encode(["status" => "error", "message" => "Datos incompletos. Título y descripción son obligatorios."]);
            return;
        }

        try {
            // Iniciar Transacción 
            $this->conn->beginTransaction();

            $query = "INSERT INTO ofertas (titulo, descripcion, estado) VALUES (:titulo, :descripcion, 'activa')";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":titulo", $data->titulo);
            $stmt->bindParam(":descripcion", $data->descripcion);
            $stmt->execute();

            // Confirmar Transacción
            $this->conn->commit();

            // Respuesta JSON y código HTTP correcto 
            http_response_code(201); // Created
            echo json_encode(["status" => "success", "message" => "Oferta laboral creada con éxito."]);

        } catch (Exception $e) {
            // Revertir Transacción en caso de error
            $this->conn->rollBack();
            http_response_code(500); // Internal Server Error
            echo json_encode(["status" => "error", "message" => "Error al crear la oferta: " . $e->getMessage()]);
        }
    }

    

    // 3. Desactivar (dar de baja) una oferta laboral
    public function desactivarOferta($id) {
        try {
            $this->conn->beginTransaction();

            // Baja lógica (no se elimina de la base de datos)
            $query = "UPDATE ofertas SET estado = 'inactiva' WHERE id = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":id", $id);
            $stmt->execute();

            if ($stmt->rowCount() > 0) {
                $this->conn->commit();
                http_response_code(200); // OK
                echo json_encode(["status" => "success", "message" => "Oferta dada de baja correctamente."]);
            } else {
                $this->conn->rollBack();
                http_response_code(404); // Not Found
                echo json_encode(["status" => "error", "message" => "Oferta no encontrada."]);
            }

        } catch (Exception $e) {
            $this->conn->rollBack();
            http_response_code(500);
            echo json_encode(["status" => "error", "message" => "Error al desactivar la oferta."]);
        }
    }

    // 4. Ver lista de ofertas laborales activas
    public function listarOfertasActivas() {
        try {
            $query = "SELECT id, titulo, descripcion FROM ofertas WHERE estado = 'activa'";
            $stmt = $this->conn->prepare($query);
            $stmt->execute();

            $ofertas = $stmt->fetchAll(PDO::FETCH_ASSOC);

            http_response_code(200);
            echo json_encode(["status" => "success", "data" => $ofertas]);

        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(["status" => "error", "message" => "Error al obtener las ofertas."]);
        }
    }
    
    // métodos
    
    // 2. Editar información de una oferta existente
    public function editarOferta($id, $data) {
        if (empty($data->titulo) || empty($data->descripcion)) {
            http_response_code(400); // Bad Request
            echo json_encode(["status" => "error", "message" => "Título y descripción son obligatorios."]);
            return;
        }

        try {
            $this->conn->beginTransaction(); // Transacción
            $query = "UPDATE ofertas SET titulo = :titulo, descripcion = :descripcion WHERE id = :id AND estado = 'activa'";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":titulo", $data->titulo);
            $stmt->bindParam(":descripcion", $data->descripcion);
            $stmt->bindParam(":id", $id);
            $stmt->execute();

            if ($stmt->rowCount() > 0) {
                $this->conn->commit();
                http_response_code(200);
                echo json_encode(["status" => "success", "message" => "Oferta actualizada correctamente."]);
            } else {
                $this->conn->rollBack();
                http_response_code(404);
                echo json_encode(["status" => "error", "message" => "Oferta no encontrada o está inactiva."]);
            }
        } catch (Exception $e) {
            $this->conn->rollBack();
            http_response_code(500);
            echo json_encode(["status" => "error", "message" => "Error al actualizar oferta."]);
        }
    }

    // 5. Ver lista de postulantes asociados a cada oferta laboral
    public function listarPostulantes($oferta_id) {
        try {
            $query = "SELECT p.id as postulacion_id, c.nombre, c.email, p.estado, p.comentario 
                      FROM postulaciones p 
                      JOIN candidatos c ON p.candidato_id = c.id 
                      WHERE p.oferta_id = :oferta_id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":oferta_id", $oferta_id);
            $stmt->execute();

            $postulantes = $stmt->fetchAll(PDO::FETCH_ASSOC);
            http_response_code(200);
            echo json_encode(["status" => "success", "data" => $postulantes]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(["status" => "error", "message" => "Error al obtener postulantes."]);
        }
    }
}
?>