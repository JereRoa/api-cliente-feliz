<?php
class PostulacionController {
    private $conn;

    public function __construct($db) {
        $this->conn = $db;
    }

    // 6. Postular a una oferta específica (Perfil Candidato)[cite: 4]
    public function postular($data) {
        if (empty($data->oferta_id) || empty($data->candidato_id)) {
            http_response_code(400);
            echo json_encode(["status" => "error", "message" => "Faltan datos de la postulación."]);
            return;
        }

        try {
            $this->conn->beginTransaction();
            $query = "INSERT INTO postulaciones (oferta_id, candidato_id, estado) VALUES (:oferta_id, :candidato_id, 'Postulando')";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":oferta_id", $data->oferta_id);
            $stmt->bindParam(":candidato_id", $data->candidato_id);
            $stmt->execute();

            $this->conn->commit();
            http_response_code(201); // Created
            echo json_encode(["status" => "success", "message" => "Postulación enviada exitosamente."]);
        } catch (Exception $e) {
            $this->conn->rollBack();
            http_response_code(500);
            echo json_encode(["status" => "error", "message" => "Error al postular."]);
        }
    }

    // 7. Actualizar el estado de la postulación y registrar comentarios (Perfil Reclutador)[cite: 4]
    public function actualizarEstado($id, $data) {
        $estadosValidos = ['Postulando', 'Revisando', 'Entrevista Psicológica', 'Entrevista Personal', 'Seleccionado', 'Descartado'];
        
        if (empty($data->estado) || !in_array($data->estado, $estadosValidos) || empty($data->comentario)) {
            http_response_code(400);
            echo json_encode(["status" => "error", "message" => "Estado inválido o comentario ausente."]);
            return;
        }

        try {
            $this->conn->beginTransaction();
            $query = "UPDATE postulaciones SET estado = :estado, comentario = :comentario WHERE id = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(":estado", $data->estado);
            $stmt->bindParam(":comentario", $data->comentario);
            $stmt->bindParam(":id", $id);
            $stmt->execute();

            if ($stmt->rowCount() > 0) {
                $this->conn->commit();
                http_response_code(200);
                echo json_encode(["status" => "success", "message" => "Estado y comentario actualizados correctamente."]);
            } else {
                $this->conn->rollBack();
                http_response_code(404);
                echo json_encode(["status" => "error", "message" => "Postulación no encontrada."]);
            }
        } catch (Exception $e) {
            $this->conn->rollBack();
            http_response_code(500);
            echo json_encode(["status" => "error", "message" => "Error al actualizar la postulación."]);
        }
    }
}
?>