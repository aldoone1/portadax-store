<?php
namespace Drupal\portadax_store\Service;

class MailNotifier {
  public static function enviar(array $ped, string $evento, bool $forzar = FALSE): bool {
    $st = \Drupal::state();
    $url = trim((string) $st->get('portadax_store.mail_webhook_url', ''));
    $sec = trim((string) $st->get('portadax_store.mail_secret', ''));
    $email = trim((string) ($ped['cliente_email'] ?? ''));
    $cod = (string) ($ped['codigo'] ?? '');
    if ($cod === '' || $url === '' || stripos($url, 'https://') !== 0 || $sec === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
      return FALSE;
    }
    $enviados = $st->get('portadax_store.mail_sent', []);
    if (!is_array($enviados)) { $enviados = []; }
    $key = $cod . ':' . $evento;
    if (!$forzar && isset($enviados[$key])) { return FALSE; }
    $items = [];
    foreach (is_array($ped['items'] ?? NULL) ? $ped['items'] : [] as $it) {
      $items[] = [
        'sku' => (string) ($it['sku'] ?? ''),
        'nombre' => (string) ($it['nombre_producto'] ?? ''),
        'cantidad' => (int) ($it['cantidad'] ?? 1),
        'subtotal' => (float) ($it['subtotal'] ?? 0),
      ];
    }
    $payload = [
      'evento' => $evento,
      'codigo' => $cod,
      'estado' => (string) ($ped['estado'] ?? ''),
      'cliente_nombre' => (string) ($ped['cliente_nombre'] ?? ''),
      'cliente_email' => $email,
      'metodo_pago' => (string) ($ped['metodo_pago'] ?? ''),
      'referencia_pago' => (string) ($ped['referencia_pago'] ?? ''),
      'total' => (float) ($ped['total'] ?? 0),
      'yape_numero' => (string) $st->get('portadax_store.yape_numero', ''),
      'yape_titular' => (string) $st->get('portadax_store.yape_titular', 'portaDAX'),
      'url_comprobante' => 'https://18.214.162.32/tienda/pedido/' . rawurlencode($cod) . '?token=' . rawurlencode((string) ($ped['token_consulta'] ?? '')),
      'items' => $items,
    ];
    try {
      $res = \Drupal::httpClient()->post($url, [
        'headers' => ['X-Mail-Secret' => $sec, 'Content-Type' => 'application/json'],
        'json' => $payload,
        'timeout' => 8,
        'connect_timeout' => 5,
      ]);
      if ($res->getStatusCode() >= 200 && $res->getStatusCode() < 300) {
        $enviados[$key] = time();
        $st->set('portadax_store.mail_sent', $enviados);
        return TRUE;
      }
    } catch (\Throwable $e) {
      \Drupal::logger('portadax_store')->warning('Correo @ev (@cod) falló: @msg', ['@ev' => $evento, '@cod' => $cod, '@msg' => $e->getMessage()]);
    }
    return FALSE;
  }
}
