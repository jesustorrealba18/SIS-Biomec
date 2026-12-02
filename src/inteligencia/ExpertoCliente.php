<?php

namespace GrupoProyecto\SisBiomec\inteligencia;

/**
 * Cliente HTTP del microservicio Servicio Experto (Python/FastAPI).
 *
 * Comunica el monolito con la API v1 del componente inteligente:
 *   GET  /health       -> disponible()
 *   POST /v1/evaluar   -> evaluar()
 *
 * Configuracion via .env: EXPERTO_API_URL, EXPERTO_API_KEY.
 */
class ExpertoCliente {

    private string $url;
    private string $apiKey;
    private int $timeout;

    public function __construct(?string $url = null, ?string $apiKey = null, ?int $timeout = null) {
        $this->url    = $url ?? ($_ENV['EXPERTO_API_URL'] ?? 'http://127.0.0.1:8000');
        $this->apiKey = $apiKey ?? ($_ENV['EXPERTO_API_KEY'] ?? '');
        $this->timeout = $timeout ?? 5;
    }

    /**
     * true si el microservicio responde /health correctamente.
     */
    public function disponible(): bool {
        $res = $this->request('GET', '/health', null, 2);
        return $res !== null && ($res['status'] ?? '') === 'ok';
    }

    /**
     * POST /v1/evaluar con el batch de facts.
     * @param array $atletasFacts lista de payloads FactsAtleta.
     * @return array respuesta completa del microservicio (EvaluacionResponse).
     * @throws ExpertoException si el servicio no responde o devuelve error.
     */
    public function evaluar(array $atletasFacts): array {
        $res = $this->request('POST', '/v1/evaluar', ['atletas' => array_values($atletasFacts)], $this->timeout);
        if ($res === null) {
            throw new ExpertoException('El microservicio Sistema Experto no respondio.');
        }
        if (!isset($res['resultados']) || !is_array($res['resultados'])) {
            throw new ExpertoException('Respuesta invalida del microservicio Sistema Experto.');
        }
        return $res;
    }

    /**
     * Ejecuta la peticion cURL y decodifica el JSON de respuesta.
     * Devuelve null ante cualquier fallo de red / timeout (no lanza).
     */
    private function request(string $metodo, string $ruta, ?array $cuerpo, int $timeout): ?array {
        if (!function_exists('curl_init')) {
            error_log('ExpertoCliente: extension cURL no disponible.');
            return null;
        }

        $ch = curl_init(rtrim($this->url, '/') . $ruta);
        if ($ch === false) {
            return null;
        }

        $cabeceras = ['Accept: application/json'];
        if ($cuerpo !== null) {
            $cabeceras[] = 'Content-Type: application/json';
        }
        if ($this->apiKey !== '') {
            $cabeceras[] = 'X-API-Key: ' . $this->apiKey;
        }

        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $metodo,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_CONNECTTIMEOUT => min(2, $timeout),
            CURLOPT_HTTPHEADER => $cabeceras,
        ]);

        if ($cuerpo !== null) {
            $json = json_encode($cuerpo);
            if ($json === false) {
                curl_close($ch);
                return null;
            }
            curl_setopt($ch, CURLOPT_POSTFIELDS, $json);
        }

        $crudo = curl_exec($ch);
        $codigo = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($crudo === false || $codigo >= 400) {
            error_log("ExpertoCliente: fallo $metodo $ruta (HTTP $codigo) $error");
            return null;
        }

        $decodificado = json_decode((string)$crudo, true);
        return is_array($decodificado) ? $decodificado : null;
    }
}
