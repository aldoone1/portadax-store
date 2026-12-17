<?php

namespace Drupal\portadax_store\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\portadax_store\Service\StoreService;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

class ApiController extends ControllerBase {

  protected function jsonNoCache(array $data, int $status = 200, ?Cookie $cookie = NULL): JsonResponse {
    $res = new JsonResponse($data, $status, ['Cache-Control' => 'no-store, no-cache, must-revalidate']);
    if ($cookie) {
      $res->headers->setCookie($cookie);
    }
    return $res;
  }

  protected function getCartToken(Request $request): array {
    $token = (string) $request->cookies->get('pdx_cart', '');
    $newCookie = NULL;
    if (!preg_match('/^[a-f0-9]{32}$/', $token)) {
      $token = bin2hex(random_bytes(16));
      $newCookie = Cookie::create('pdx_cart', $token, time() + 2592000, '/', NULL, $request->isSecure(), TRUE, FALSE, Cookie::SAMESITE_LAX);
    }
    return [$token, $newCookie];
  }

  protected function sameOrigin(Request $request): bool {
    $origin = (string) $request->headers->get('Origin', '');
    if ($origin !== '') {
      $host = parse_url($origin, PHP_URL_HOST);
      return $host && strcasecmp($host, $request->getHost()) === 0;
    }
    return TRUE;
  }

  protected function apiKeyValid(Request $request): bool {
    $expected = (string) \Drupal::state()->get('portadax_store.api_key', '');
    $given = (string) $request->headers->get('X-Portadax-Key', '');
    return $expected !== '' && $given !== '' && hash_equals($expected, $given);
  }

  public function carrito(Request $request): JsonResponse {
    $store = new StoreService();
    [$token, $cookie] = $this->getCartToken($request);

    if ($request->getMethod() === 'GET') {
      return $this->jsonNoCache(['ok' => TRUE, 'carrito' => $store->getCart($token)], 200, $cookie);
    }
    if (!$this->sameOrigin($request)) {
      return $this->jsonNoCache(['ok' => FALSE, 'error' => 'Origen no permitido.'], 403);
    }
    $data = json_decode($request->getContent(), TRUE);
    if (!is_array($data)) {
      $data = $request->request->all();
    }
    try {
      $action = (string) ($data['action'] ?? 'add');
      $pid = (int) ($data['producto_id'] ?? 0);
      $qty = (int) ($data['cantidad'] ?? 1);
      $cart = $store->updateCart($token, $action, $pid, $qty);
      return $this->jsonNoCache(['ok' => TRUE, 'carrito' => $cart], 200, $cookie);
    } catch (\Throwable $e) {
      return $this->jsonNoCache(['ok' => FALSE, 'error' => $e->getMessage()], 400, $cookie);
    }
  }

  public function checkout(Request $request): JsonResponse {
    if (!$this->sameOrigin($request)) {
      return $this->jsonNoCache(['ok' => FALSE, 'error' => 'Origen no permitido.'], 403);
    }
    $store = new StoreService();
    [$token, $cookie] = $this->getCartToken($request);
    $data = json_decode($request->getContent(), TRUE);
    if (!is_array($data)) {
      $data = $request->request->all();
    }
    try {
      if (($data['action'] ?? '') === 'simular_pago') {
        $codigo = trim((string) ($data['codigo'] ?? ''));
        $token = trim((string) ($data['token'] ?? ''));
        $resultado = $store->simularPago($codigo, $token);
        $redirect = '/tienda/pedido/' . rawurlencode($resultado['codigo']) . '?token=' . rawurlencode($token);
        return $this->jsonNoCache(['ok' => TRUE, 'pago' => $resultado, 'redirect' => $redirect]);
      }
      $res = $store->crearPedido($token, $data);
      // Inicio aviso n8n portadax
      try {
        $pedCreado = $store->getPedido((string) ($res['codigo'] ?? ''));
        if (is_array($pedCreado)) {
          \Drupal\portadax_store\Service\MailNotifier::enviar($pedCreado, 'PEDIDO_CREADO');
        }
      } catch (\Throwable $eMail) {
        \Drupal::logger('portadax_store')->warning('Aviso n8n al crear pedido: @m', ['@m' => $eMail->getMessage()]);
      }
      // Fin aviso n8n portadax
$res['redirect'] = '/tienda/pedido/' . urlencode($res['codigo']) . '?token=' . urlencode($res['token']);
      return $this->jsonNoCache(['ok' => TRUE, 'pedido' => $res], 201, $cookie);
    } catch (\InvalidArgumentException $e) {
      return $this->jsonNoCache(['ok' => FALSE, 'error' => $e->getMessage()], 400, $cookie);
    } catch (\Throwable $e) {
      return $this->jsonNoCache(['ok' => FALSE, 'error' => $e->getMessage()], 409, $cookie);
    }
  }

  public function productos(Request $request): JsonResponse {
    $store = new StoreService();
    $rows = $store->getProductos([
      'solo_activos' => TRUE,
      'categoria' => (string) $request->query->get('categoria', ''),
      'q' => (string) $request->query->get('q', ''),
    ]);
    $out = [];
    foreach ($rows as $r) {
      $out[] = [
        'id' => (int) $r['id'],
        'sku' => $r['sku'],
        'nombre' => $r['nombre'],
        'categoria' => $r['categoria'],
        'color' => $r['color'],
        'capacidad_litros' => (int) $r['capacidad_litros'],
        'material' => $r['material'],
        'tamano_laptop' => $r['tamano_laptop'],
        'precio' => (float) $r['precio'],
        'precio_anterior' => $r['precio_anterior'] !== NULL ? (float) $r['precio_anterior'] : NULL,
        'stock_actual' => (int) $r['stock_actual'],
        'en_stock' => ((int) $r['stock_actual']) > 0,
        'imagen_principal' => $r['imagen_principal'],
        'imagenes' => $r['imagenes'],
        'url' => '/tienda/producto/' . (int) $r['id'],
      ];
    }
    return $this->jsonNoCache(['ok' => TRUE, 'moneda' => 'PEN', 'total' => count($out), 'productos' => $out]);
  }

  public function producto($id): JsonResponse {
    $store = new StoreService();
    $r = $store->getProducto((int) $id, TRUE);
    if (!$r) {
      return $this->jsonNoCache(['ok' => FALSE, 'error' => 'Mochila no encontrada.'], 404);
    }
    return $this->jsonNoCache([
      'ok' => TRUE,
      'moneda' => 'PEN',
      'producto' => [
        'id' => (int) $r['id'],
        'sku' => $r['sku'],
        'nombre' => $r['nombre'],
        'categoria' => $r['categoria'],
        'descripcion' => $r['descripcion'],
        'color' => $r['color'],
        'capacidad_litros' => (int) $r['capacidad_litros'],
        'material' => $r['material'],
        'tamano_laptop' => $r['tamano_laptop'],
        'precio' => (float) $r['precio'],
        'stock_actual' => (int) $r['stock_actual'],
        'imagenes' => $r['imagenes'],
      ],
    ]);
  }

  public function pedido(Request $request, $codigo): JsonResponse {
    $store = new StoreService();
    $ped = $store->getPedido((string) $codigo);
    if (!$ped) {
      return $this->jsonNoCache(['ok' => FALSE, 'error' => 'Pedido no encontrado.'], 404);
    }
    $tok = (string) $request->query->get('token', '');
    $authorized = $this->apiKeyValid($request) || ($tok !== '' && hash_equals((string) $ped['token_consulta'], $tok));
    if (!$authorized) {
      return $this->jsonNoCache(['ok' => FALSE, 'error' => 'No autorizado. Envía header X-Portadax-Key o token válido.'], 401);
    }
    unset($ped['token_consulta']);
    return $this->jsonNoCache(['ok' => TRUE, 'pedido' => $ped]);
  }

  public function pedidoEstado(Request $request, $codigo): JsonResponse {
    if (!$this->apiKeyValid($request)) {
      return $this->jsonNoCache(['ok' => FALSE, 'error' => 'X-Portadax-Key inválido o ausente.'], 401);
    }
    $data = json_decode($request->getContent(), TRUE) ?: [];
    $estado = (string) ($data['estado'] ?? '');
    $refPago = (string) ($data['referencia_pago'] ?? '');
    $origen = (string) ($data['origen'] ?? 'webhook_n8n');
    try {
      $store = new StoreService();
      $res = $store->cambiarEstadoPedido((string) $codigo, $estado, $refPago, $origen);
      return $this->jsonNoCache(['ok' => TRUE, 'resultado' => $res]);
    } catch (\InvalidArgumentException $e) {
      return $this->jsonNoCache(['ok' => FALSE, 'error' => $e->getMessage()], 400);
    } catch (\Throwable $e) {
      return $this->jsonNoCache(['ok' => FALSE, 'error' => $e->getMessage()], 409);
    }
  }
}
