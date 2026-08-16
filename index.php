<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, PUT, PATCH");

require_once 'Database.php';
require_once 'OfertaController.php';
require_once 'PostulacionController.php'; // Agregamos el archivo

$database = new Database();
$db = $database->getConnection();

// Ahora sí, creamos los controladores usando $db
$ofertaCtrl = new OfertaController($db);
$postulacionCtrl = new PostulacionController($db);

$method = $_SERVER['REQUEST_METHOD'];
$uri = isset($_SERVER['PATH_INFO']) ? explode('/', trim($_SERVER['PATH_INFO'], '/')) : [];
$recurso = isset($uri[0]) ? $uri[0] : '';
$id = isset($uri[1]) ? $uri[1] : null;
$accion = isset($uri[2]) ? $uri[2] : null;

// ==========================================
// RUTAS DE LA API
// ==========================================

if ($recurso === 'ofertas') {
    
    // 1. Crear nueva oferta laboral (Perfil reclutador)
    if ($method === 'POST' && !$id) {
        $data = json_decode(file_get_contents("php://input"));
        $ofertaCtrl->crearOferta($data);
    } 
    // 2. Editar información de una oferta existente (Perfil reclutador)
    elseif ($method === 'PUT' && $id && !$accion) {
        $data = json_decode(file_get_contents("php://input"));
        $ofertaCtrl->editarOferta($id, $data);
    }
    // 3. Desactivar oferta laboral (Perfil reclutador)
    elseif ($method === 'PATCH' && $id && $accion === 'estado') {
        $ofertaCtrl->desactivarOferta($id);
    }
    // 4. Ver lista de ofertas laborales activas (Perfil candidato)
    elseif ($method === 'GET' && $id === 'activas') {
        $ofertaCtrl->listarOfertasActivas();
    }
    // 5. Ver lista de postulantes asociados a cada oferta laboral (Perfil reclutador)
    elseif ($method === 'GET' && $id && $accion === 'postulantes') {
        $ofertaCtrl->listarPostulantes($id);
    }
    else {
        http_response_code(404);
        echo json_encode(["status" => "error", "message" => "Ruta de ofertas no encontrada"]);
    }
    
} 
elseif ($recurso === 'postulaciones') {
    
    // 6. Postular a una oferta específica (Perfil candidato)
    if ($method === 'POST' && !$id) {
        $data = json_decode(file_get_contents("php://input"));
        $postulacionCtrl->postular($data);
    }
    // 7. Actualizar el estado de la postulación (Perfil reclutador)
    elseif ($method === 'PATCH' && $id && $accion === 'estado') {
        $data = json_decode(file_get_contents("php://input"));
        $postulacionCtrl->actualizarEstado($id, $data);
    }
    else {
        http_response_code(404);
        echo json_encode(["status" => "error", "message" => "Ruta de postulaciones no encontrada"]);
    }
    
} 
else {
    http_response_code(404);
    echo json_encode(["status" => "error", "message" => "Endpoint no encontrado"]);
}
?>