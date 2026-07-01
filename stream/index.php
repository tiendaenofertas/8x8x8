<?php
declare(strict_types=1);
require_once __DIR__ . "/../config/config.php";

class MP4FastStream {
    private string $clientIP;

    public function __construct() {
        if (ob_get_level()) ob_end_clean();
        setSecurityHeaders();
        $this->clientIP = getClientIP();
    }

    public function process(): void {
        if (!validateReferer()) { $this->showError("Acceso no autorizado", 403); return; }

        $id = preg_replace('/[^a-zA-Z0-9]/', '', $_GET["v"] ?? "");
        if (empty($id)) { $this->showError("Datos requeridos", 400); return; }

        $subDir = substr($id, 0, 2);
        $file = __DIR__ . '/../config/links/' . $subDir . '/' . $id . '.json';
        
        if (!file_exists($file)) { $this->showError("Video no encontrado", 404); return; }

        $data = json_decode(file_get_contents($file), true);
        $url = $data['link'] ?? '';

        if (!validateUrl($url)) { $this->showError("URL inválida", 400); return; }

        // --- 🛡️ INICIO BLINDAJE POR TOKEN DE IP + NAVEGADOR ---
        if (strpos($url, 's3-proxy') !== false || strpos($url, 'sdnx') !== false || strpos($url, 'stream.php') !== false) {
            $parsed_url = parse_url($url);
            parse_str($parsed_url['query'] ?? '', $query_params);
            
            if (isset($query_params['v'])) {
                $embedCode = $query_params['v'];
                $expires = time() + 10800; // Expira en 3 horas
                
                // MISMA CLAVE MAESTRA QUE EN s3-proxy.php
                $secret_key = "TokeN_Sup3r_S3gur0_XvidsPr0_2026!"; 
                
                // 🚀 NUEVO: Capturamos el User-Agent para sincronizar con la seguridad del s3-proxy.php
                $viewer_ua = md5($_SERVER['HTTP_USER_AGENT'] ?? 'Unknown');
                
                // Generamos el token usando la IP + NAVEGADOR + TIEMPO
                $token = hash_hmac('sha256', $embedCode . $this->clientIP . $viewer_ua . $expires, $secret_key);
                
                $baseUrl = explode('?', $url)[0];
                $url = $baseUrl . '?v=' . $embedCode . '&e=' . $expires . '&t=' . $token;
            }
        }
        // --- 🛡️ FIN BLINDAJE ---

        // REDIRECCIÓN DIRECTA (NO PROXY) - Ultra rápido, 0 consumo de ancho de banda
        header("Location: " . $url, true, 302);
        exit;
    }

    private function showError(string $message, int $code = 400): void {
        http_response_code($code); header('Content-Type: application/json');
        echo json_encode(['error' => $message]); exit;
    }
}

$stream = new MP4FastStream();
$stream->process();
?>
