<?php

namespace Drupal\portadax_store\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Render\Markup;
use Drupal\portadax_store\Service\StoreService;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;

class AdminController extends ControllerBase {

  protected function csrf(): string {
    return \Drupal::csrfToken()->get('portadax_admin');
  }

  protected function verifyCsrf(Request $request): bool {
    return \Drupal::csrfToken()->validate((string) $request->request->get('form_token', ''), 'portadax_admin');
  }

  protected function wrap(string $active, string $innerHtml): array {
    $tabs = [
      'dashboard' => ['/admin/portadax', 'Resumen'],
      'productos' => ['/admin/portadax/productos', 'Mochilas'],
      'inventario' => ['/admin/portadax/inventario', 'Inventario y Kardex'],
      'pedidos' => ['/admin/portadax/pedidos', 'Pedidos'],
      'integracion' => ['/admin/portadax/integracion', 'API n8n / Pagos'],
    ];
    $nav = '';
    foreach ($tabs as $key => [$url, $label]) {
      $cls = $active === $key ? 'active' : '';
      $nav .= '<a href="' . $url . '" class="' . $cls . '">' . StoreService::e($label) . '</a>';
    }
    $nav .= '<a href="/tienda" target="_blank" class="ext">↗ Ver tienda</a>';
    $html = '<div class="pdx-admin"><nav class="pdx-ad-nav">' . $nav . '</nav>' . $innerHtml . '</div>';
    return [
      '#markup' => Markup::create($html),
      '#attached' => ['library' => ['portadax_store/admin']],
      '#cache' => ['max-age' => 0],
    ];
  }

  public function dashboard(): array {
    $store = new StoreService();
    $s = $store->getDashboardStats();
    $ing = StoreService::money($s['ingresos_pagados']);
    $lowRows = '';
    foreach ($s['stock_bajo'] as $p) {
      $lowRows .= '<tr><td>' . StoreService::e($p['sku']) . '</td><td>' . StoreService::e($p['nombre']) . '</td><td><strong>' . (int) $p['stock_actual'] . '</strong> / mín. ' . (int) $p['stock_minimo'] . '</td><td><a href="/admin/portadax/inventario">Reponer →</a></td></tr>';
    }
    if ($lowRows === '') {
      $lowRows = '<tr><td colspan="4">Sin alertas de stock bajo.</td></tr>';
    }
    $pedRows = '';
    $est = StoreService::estados();
    foreach ($s['ultimos_pedidos'] as $ped) {
      $cod = StoreService::e($ped['codigo']);
      $lbl = StoreService::e($est[$ped['estado']]['label'] ?? $ped['estado']);
      $col = StoreService::e($est[$ped['estado']]['color'] ?? '#475569');
      $pedRows .= '<tr><td><a href="/admin/portadax/pedidos/' . urlencode($ped['codigo']) . '"><strong>' . $cod . '</strong></a></td><td>' . StoreService::e($ped['cliente_nombre']) . '</td><td><span class="pdx-ad-pill" style="background:' . $col . '">' . $lbl . '</span></td><td>' . StoreService::money($ped['total']) . '</td></tr>';
    }
    if ($pedRows === '') {
      $pedRows = '<tr><td colspan="4">Aún no hay pedidos registrados.</td></tr>';
    }
    $html = <<<HTML
<div class="pdx-kpis">
  <div class="pdx-kpi"><span>Mochilas activas</span><strong>{$s['productos_activos']}</strong></div>
  <div class="pdx-kpi"><span>Unidades en stock</span><strong>{$s['unidades_stock']}</strong></div>
  <div class="pdx-kpi"><span>Pedidos totales</span><strong>{$s['total_pedidos']}</strong></div>
  <div class="pdx-kpi"><span>Pendientes de pago</span><strong>{$s['pendientes_pago']}</strong></div>
  <div class="pdx-kpi"><span>Ventas confirmadas</span><strong>{$ing}</strong></div>
</div>
<div class="pdx-ad-grid">
  <div class="pdx-ad-card">
    <h3>Alertas de stock bajo</h3>
    <table class="pdx-ad-table"><thead><tr><th>SKU</th><th>Modelo</th><th>Stock</th><th>Acción</th></tr></thead><tbody>{$lowRows}</tbody></table>
  </div>
  <div class="pdx-ad-card">
    <h3>Últimos pedidos</h3>
    <table class="pdx-ad-table"><thead><tr><th>Código</th><th>Cliente</th><th>Estado</th><th>Total</th></tr></thead><tbody>{$pedRows}</tbody></table>
  </div>
</div>
HTML;
    return $this->wrap('dashboard', $html);
  }

  public function productos(): array {
    $store = new StoreService();
    $prods = $store->getProductos();
    $tok = $this->csrf();
    $rows = '';
    foreach ($prods as $p) {
      $id = (int) $p['id'];
      $img = StoreService::e($p['imagen_principal']);
      $sku = StoreService::e($p['sku']);
      $nom = StoreService::e($p['nombre']);
      $cat = StoreService::e($p['categoria']);
      $pr = StoreService::money($p['precio']);
      $st = (int) $p['stock_actual'];
      $min = (int) $p['stock_minimo'];
      $stCls = $st <= 0 ? 'bad' : ($st <= $min ? 'warn' : 'ok');
      $dest = (int) $p['destacado'] === 1 ? '⭐ Carrusel' : '—';
      $act = (int) $p['activo'] === 1 ? 'Activo' : 'Oculto';
      $rows .= <<<HTML
<tr>
  <td><img src="{$img}" style="width:68px;height:46px;object-fit:cover;border-radius:6px"></td>
  <td><strong>{$sku}</strong></td>
  <td>{$nom}<br><small>{$cat} · {$act}</small></td>
  <td>{$pr}</td>
  <td><span class="pdx-ad-badge {$stCls}">{$st} unid.</span></td>
  <td>{$dest}</td>
  <td class="pdx-ad-actions">
    <a class="pdx-ad-btn" href="/admin/portadax/productos/{$id}/editar">Editar</a>
    <form method="post" action="/admin/portadax/productos/{$id}/eliminar" style="display:inline" onsubmit="return confirm('¿Eliminar o desactivar esta mochila?');">
      <input type="hidden" name="form_token" value="{$tok}">
      <button type="submit" class="pdx-ad-btn del">Quitar</button>
    </form>
  </td>
</tr>
HTML;
    }
    $html = '<div class="pdx-ad-card"><div class="pdx-ad-head"><h2>Catálogo de Mochilas</h2><a class="pdx-ad-btn primary" href="/admin/portadax/productos/nuevo">+ Nueva mochila</a></div>'
      . '<table class="pdx-ad-table"><thead><tr><th>Vista</th><th>SKU</th><th>Modelo</th><th>Precio</th><th>Stock</th><th>Portada</th><th>Acciones</th></tr></thead><tbody>' . $rows . '</tbody></table></div>';
    return $this->wrap('productos', $html);
  }

  public function productoForm($id = 0): array {
    $store = new StoreService();
    $p = (int) $id > 0 ? $store->getProducto((int) $id) : NULL;
    $pid = $p ? (int) $p['id'] : 0;
    $tok = $this->csrf();
    $sku = StoreService::e($p['sku'] ?? '');
    $nom = StoreService::e($p['nombre'] ?? '');
    $desc = StoreService::e($p['descripcion'] ?? '');
    $col = StoreService::e($p['color'] ?? '');
    $cap = (int) ($p['capacidad_litros'] ?? 20);
    $mat = StoreService::e($p['material'] ?? '');
    $lap = StoreService::e($p['tamano_laptop'] ?? 'Hasta 15.6"');
    $pr = $p ? (string) $p['precio'] : '';
    $pAnt = $p && $p['precio_anterior'] !== NULL ? (string) $p['precio_anterior'] : '';
    $stock = (int) ($p['stock_actual'] ?? 0);
    $min = (int) ($p['stock_minimo'] ?? 5);
    $dest = ($p && (int) $p['destacado'] === 1) ? 'checked' : '';
    $act = (!$p || (int) $p['activo'] === 1) ? 'checked' : '';
    $catSel = $p['categoria'] ?? 'Urbana';
    $catOpts = '';
    foreach (StoreService::categorias() as $c) {
      $sel = $c === $catSel ? 'selected' : '';
      $catOpts .= '<option value="' . StoreService::e($c) . '" ' . $sel . '>' . StoreService::e($c) . '</option>';
    }
    $gallery = '';
    if ($p) {
      foreach ($p['imagenes'] as $u) {
        $uE = StoreService::e($u);
        $gallery .= '<label class="pdx-ad-img"><img src="' . $uE . '"><br><input type="checkbox" name="quitar_imagenes[]" value="' . $uE . '"> Quitar</label>';
      }
    }
    $titulo = $pid > 0 ? 'Editar mochila' : 'Nueva mochila';
    $html = <<<HTML
<div class="pdx-ad-card">
  <h2>{$titulo}</h2>
  <form method="post" action="/admin/portadax/productos/guardar" enctype="multipart/form-data" class="pdx-ad-form">
    <input type="hidden" name="form_token" value="{$tok}">
    <input type="hidden" name="id" value="{$pid}">
    <div class="pdx-ad-fgrid">
      <label>SKU *<input required name="sku" value="{$sku}" placeholder="PDX-URB-07"></label>
      <label>Nombre *<input required name="nombre" value="{$nom}" placeholder="portaDAX Pro..."></label>
      <label>Categoría<select name="categoria">{$catOpts}</select></label>
      <label>Color<input name="color" value="{$col}"></label>
      <label>Precio (S/) *<input required type="number" step="0.01" min="0" name="precio" value="{$pr}"></label>
      <label>Precio anterior (opcional)<input type="number" step="0.01" min="0" name="precio_anterior" value="{$pAnt}"></label>
      <label>Stock actual<input type="number" min="0" name="stock_actual" value="{$stock}"></label>
      <label>Stock mínimo alerta<input type="number" min="0" name="stock_minimo" value="{$min}"></label>
      <label>Capacidad (litros)<input type="number" min="1" name="capacidad_litros" value="{$cap}"></label>
      <label>Material<input name="material" value="{$mat}"></label>
      <label>Laptop compatible<input name="tamano_laptop" value="{$lap}"></label>
      <label>Subir imágenes (JPG/PNG/WEBP)<input type="file" name="imagenes[]" multiple accept="image/jpeg,image/png,image/webp"></label>
    </div>
    <label>Descripción<textarea name="descripcion" rows="3">{$desc}</textarea></label>
    <div class="pdx-ad-checks">
      <label><input type="checkbox" name="destacado" value="1" {$dest}> Mostrar en carrusel principal de portada</label>
      <label><input type="checkbox" name="activo" value="1" {$act}> Activo / visible en tienda</label>
    </div>
    <div class="pdx-ad-gallery">{$gallery}</div>
    <div class="pdx-ad-actions">
      <button type="submit" class="pdx-ad-btn primary">Guardar mochila</button>
      <a href="/admin/portadax/productos" class="pdx-ad-btn">Cancelar</a>
    </div>
  </form>
</div>
HTML;
    return $this->wrap('productos', $html);
  }

  public function productoGuardar(Request $request): RedirectResponse {
    if (!$this->verifyCsrf($request)) {
      $this->messenger()->addError('Token de seguridad inválido. Recarga el formulario.');
      return new RedirectResponse('/admin/portadax/productos');
    }
    $nuevas = [];
    $uploaded = $request->files->get('imagenes', []);
    if (!is_array($uploaded)) {
      $uploaded = [$uploaded];
    }
    if (!is_dir(StoreService::UPLOAD_DIR)) {
      mkdir(StoreService::UPLOAD_DIR, 0775, TRUE);
    }
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    foreach ($uploaded as $file) {
      if ($file instanceof UploadedFile && $file->isValid()) {
        if ($file->getSize() > 5 * 1024 * 1024) {
          $this->messenger()->addWarning('Una imagen superaba 5 MB y no se subió.');
          continue;
        }
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $file->getPathname());
        finfo_close($finfo);
        if (!isset($allowed[$mime])) {
          $this->messenger()->addWarning('Formato de imagen no permitido (usa JPG, PNG o WEBP).');
          continue;
        }
        $fname = 'pdx-' . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
        $file->move(StoreService::UPLOAD_DIR, $fname);
        $nuevas[] = StoreService::UPLOAD_URL . '/' . $fname;
      }
    }
    try {
      $store = new StoreService();
      $data = $request->request->all();
      $store->guardarProducto($data, $nuevas, $this->currentUser()->getAccountName());
      $this->messenger()->addStatus('Mochila guardada correctamente.');
    } catch (\Throwable $e) {
      $this->messenger()->addError('Error al guardar: ' . $e->getMessage());
    }
    return new RedirectResponse('/admin/portadax/productos');
  }

  public function productoEliminar(Request $request, $id): RedirectResponse {
    if (!$this->verifyCsrf($request)) {
      $this->messenger()->addError('Token inválido.');
      return new RedirectResponse('/admin/portadax/productos');
    }
    $store = new StoreService();
    $res = $store->eliminarProducto((int) $id);
    $this->messenger()->addStatus($res === 'desactivado'
      ? 'La mochila tiene pedidos históricos; se ocultó de la tienda.'
      : 'Mochila eliminada del catálogo.');
    return new RedirectResponse('/admin/portadax/productos');
  }

  public function inventario(): array {
    $store = new StoreService();
    $prods = $store->getProductos();
    $movs = $store->getMovimientos(80);
    $tok = $this->csrf();
    $opts = '';
    $stockRows = '';
    foreach ($prods as $p) {
      $id = (int) $p['id'];
      $st = (int) $p['stock_actual'];
      $min = (int) $p['stock_minimo'];
      $cls = $st <= 0 ? 'bad' : ($st <= $min ? 'warn' : 'ok');
      $opts .= '<option value="' . $id . '">' . StoreService::e($p['sku'] . ' · ' . $p['nombre'] . ' (stock: ' . $st . ')') . '</option>';
      $stockRows .= '<tr><td>' . StoreService::e($p['sku']) . '</td><td>' . StoreService::e($p['nombre']) . '</td><td><span class="pdx-ad-badge ' . $cls . '">' . $st . '</span></td><td>' . $min . '</td></tr>';
    }
    $movRows = '';
    foreach ($movs as $m) {
      $sign = (int) $m['cantidad'] > 0 ? '+' . (int) $m['cantidad'] : (string) (int) $m['cantidad'];
      $fecha = date('d/m/Y H:i', (int) $m['creado_en']);
      $movRows .= '<tr><td>' . $fecha . '</td><td>' . StoreService::e($m['sku']) . '</td><td>' . StoreService::e($m['tipo']) . '</td><td><strong>' . $sign . '</strong></td><td>' . (int) $m['stock_anterior'] . ' → ' . (int) $m['stock_nuevo'] . '</td><td>' . StoreService::e($m['referencia']) . '</td><td>' . StoreService::e($m['motivo']) . '</td><td>' . StoreService::e($m['usuario']) . '</td></tr>';
    }
    $html = <<<HTML
<div class="pdx-ad-grid">
  <div class="pdx-ad-card">
    <h2>Movimiento de Inventario</h2>
    <form method="post" action="/admin/portadax/inventario/ajustar" class="pdx-ad-form">
      <input type="hidden" name="form_token" value="{$tok}">
      <label>Mochila<select name="producto_id" required>{$opts}</select></label>
      <div class="pdx-ad-fgrid">
        <label>Tipo de movimiento
          <select name="tipo">
            <option value="ENTRADA">ENTRADA (Sumar stock)</option>
            <option value="SALIDA">SALIDA (Descontar stock)</option>
            <option value="AJUSTE">AJUSTE (Fijar stock exacto)</option>
          </select>
        </label>
        <label>Cantidad<input type="number" min="0" required name="cantidad" value="10"></label>
      </div>
      <label>Referencia (guía/boleta)<input name="referencia" placeholder="GUIA-001"></label>
      <label>Motivo<input name="motivo" placeholder="Reposición de almacén / inventario físico"></label>
      <button type="submit" class="pdx-ad-btn primary">Registrar movimiento</button>
    </form>
  </div>
  <div class="pdx-ad-card">
    <h2>Stock actual por modelo</h2>
    <table class="pdx-ad-table"><thead><tr><th>SKU</th><th>Mochila</th><th>Stock</th><th>Mínimo</th></tr></thead><tbody>{$stockRows}</tbody></table>
  </div>
</div>
<div class="pdx-ad-card" style="margin-top:16px">
  <h2>Kardex · Historial de movimientos</h2>
  <table class="pdx-ad-table"><thead><tr><th>Fecha</th><th>SKU</th><th>Tipo</th><th>Delta</th><th>Saldo</th><th>Ref.</th><th>Motivo</th><th>Usuario</th></tr></thead><tbody>{$movRows}</tbody></table>
</div>
HTML;
    return $this->wrap('inventario', $html);
  }

  public function inventarioAjustar(Request $request): RedirectResponse {
    if (!$this->verifyCsrf($request)) {
      $this->messenger()->addError('Token inválido.');
      return new RedirectResponse('/admin/portadax/inventario');
    }
    try {
      $store = new StoreService();
      $res = $store->ajustarStock(
        (int) $request->request->get('producto_id', 0),
        (string) $request->request->get('tipo', 'ENTRADA'),
        (int) $request->request->get('cantidad', 0),
        (string) $request->request->get('motivo', ''),
        (string) $request->request->get('referencia', ''),
        $this->currentUser()->getAccountName()
      );
      $this->messenger()->addStatus('Stock actualizado: ' . $res['stock_anterior'] . ' → ' . $res['stock_nuevo'] . '.');
    } catch (\Throwable $e) {
      $this->messenger()->addError($e->getMessage());
    }
    return new RedirectResponse('/admin/portadax/inventario');
  }

  public function pedidos(Request $request): array {
    $store = new StoreService();
    $estado = (string) $request->query->get('estado', '');
    $pedidos = $store->getPedidos($estado);
    $estados = StoreService::estados();
    $chips = '<a class="pdx-ad-btn ' . ($estado === '' ? 'primary' : '') . '" href="/admin/portadax/pedidos">Todos</a>';
    foreach ($estados as $k => $info) {
      $chips .= ' <a class="pdx-ad-btn ' . ($estado === $k ? 'primary' : '') . '" href="/admin/portadax/pedidos?estado=' . urlencode($k) . '">' . StoreService::e($info['label']) . '</a>';
    }
    $rows = '';
    foreach ($pedidos as $ped) {
      $lbl = StoreService::e($estados[$ped['estado']]['label'] ?? $ped['estado']);
      $col = StoreService::e($estados[$ped['estado']]['color'] ?? '#475569');
      $rows .= '<tr><td><a href="/admin/portadax/pedidos/' . urlencode($ped['codigo']) . '"><strong>' . StoreService::e($ped['codigo']) . '</strong></a></td>'
        . '<td>' . date('d/m/Y H:i', (int) $ped['creado_en']) . '</td>'
        . '<td>' . StoreService::e($ped['cliente_nombre']) . '<br><small>' . StoreService::e($ped['cliente_telefono']) . '</small></td>'
        . '<td>' . StoreService::e($ped['tipo_entrega'] . ' / ' . $ped['metodo_pago']) . '</td>'
        . '<td><span class="pdx-ad-pill" style="background:' . $col . '">' . $lbl . '</span></td>'
        . '<td><strong>' . StoreService::money($ped['total']) . '</strong></td></tr>';
    }
    if ($rows === '') {
      $rows = '<tr><td colspan="6">No hay pedidos con ese filtro.</td></tr>';
    }
    $html = '<div class="pdx-ad-card"><h2>Pedidos</h2><div style="margin-bottom:12px">' . $chips . '</div>'
      . '<table class="pdx-ad-table"><thead><tr><th>Código</th><th>Fecha</th><th>Cliente</th><th>Entrega / Pago</th><th>Estado</th><th>Total</th></tr></thead><tbody>' . $rows . '</tbody></table></div>';
    return $this->wrap('pedidos', $html);
  }

  public function pedidoDetalle($codigo): array {
    $store = new StoreService();
    $ped = $store->getPedido((string) $codigo);
    if (!$ped) {
      return $this->wrap('pedidos', '<div class="pdx-ad-card">Pedido no encontrado.</div>');
    }
    $tok = $this->csrf();
    $estados = StoreService::estados();
    $opts = '';
    foreach ($estados as $k => $info) {
      $sel = $k === $ped['estado'] ? 'selected' : '';
      $opts .= '<option value="' . StoreService::e($k) . '" ' . $sel . '>' . StoreService::e($info['label']) . '</option>';
    }
    $rows = '';
    foreach ($ped['items'] as $it) {
      $rows .= '<tr><td>' . StoreService::e($it['sku']) . '</td><td>' . StoreService::e($it['nombre_producto']) . '</td><td>' . (int) $it['cantidad'] . '</td><td>' . StoreService::money($it['precio_unitario']) . '</td><td>' . StoreService::money($it['subtotal']) . '</td></tr>';
    }
    $codE = StoreService::e($ped['codigo']);
    $refE = StoreService::e($ped['referencia_pago']);
    $recLink = '/tienda/pedido/' . urlencode($ped['codigo']) . '?token=' . urlencode($ped['token_consulta']);
    $totalE = StoreService::e((string) $ped['total']);
    $estadoAct = (string) ($ped['estado'] ?? '');
    $validacionBox = '';
    if ($estadoAct === 'PENDIENTE_PAGO') {
      $validacionBox = '<div style="margin:16px 0;padding:16px;border:1px solid #d8b4fe;background:#faf5ff;border-radius:10px;">'
        . '<h3 style="margin:0 0 8px;color:#581c87;">Validación de pago Yape</h3>'
        . '<p style="margin:0 0 12px;color:#334155;">Verifica que haya ingresado <strong>S/ ' . $totalE . '</strong> en tu Yape. Al aprobar, Drupal marcará el pedido como <strong>PAGADO</strong> y enviará la confirmación al correo del cliente.</p>'
        . '<form method="post" action="/admin/portadax/pedidos/' . $codE . '/estado" style="display:flex;flex-wrap:wrap;gap:10px;align-items:center;margin-bottom:10px;">'
        . '<input type="hidden" name="form_token" value="' . $tok . '">'
        . '<input type="hidden" name="estado" value="PAGADO">'
        . '<input name="referencia_pago" value="' . $refE . '" placeholder="N.° operación Yape (opcional)" style="padding:10px 12px;border:1px solid #cbd5e1;border-radius:8px;min-width:0;flex:1 1 200px;max-width:100%;">'
        . '<button type="submit" style="background:#15803d;color:#fff;border:0;padding:10px 16px;border-radius:8px;font-weight:700;cursor:pointer;">Aprobar y validar pago</button>'
        . '</form>'
        . '<form method="post" action="/admin/portadax/pedidos/' . $codE . '/estado" onsubmit="return confirm(\'¿Rechazar este pedido y reponer el stock?\');">'
        . '<input type="hidden" name="form_token" value="' . $tok . '">'
        . '<input type="hidden" name="estado" value="CANCELADO">'
        . '<input type="hidden" name="referencia_pago" value="' . $refE . '">'
        . '<button type="submit" style="background:#b91c1c;color:#fff;border:0;padding:8px 14px;border-radius:8px;font-weight:600;cursor:pointer;">Rechazar y cancelar (repone stock)</button>'
        . '</form></div>';
    } elseif ($estadoAct === 'PAGADO') {
      $validacionBox = '<div style="margin:16px 0;padding:12px 16px;border:1px solid #86efac;background:#f0fdf4;color:#166534;border-radius:10px;"><strong>Pago validado y aprobado.</strong> El correo de confirmación ya corresponde enviarse al cliente.</div>';
    } elseif ($estadoAct === 'CANCELADO') {
      $validacionBox = '<div style="margin:16px 0;padding:12px 16px;border:1px solid #fecaca;background:#fef2f2;color:#991b1b;border-radius:10px;"><strong>Pedido cancelado.</strong> El stock reservado fue repuesto.</div>';
    }
    $html = <<<HTML
<div class="pdx-ad-card">
  <div class="pdx-ad-head">
    <h2>Pedido {$codE}</h2>
    <a href="{$recLink}" target="_blank" class="pdx-ad-btn">Ver comprobante cliente</a>
  </div>
  <p><strong>Cliente:</strong> {$ped['cliente_nombre']} · <strong>Doc:</strong> {$ped['cliente_documento']} · <strong>Tel:</strong> {$ped['cliente_telefono']} · <strong>Email:</strong> {$ped['cliente_email']}</p>
  <p><strong>Entrega:</strong> {$ped['tipo_entrega']} · {$ped['ciudad']} · {$ped['direccion']} · <strong>Pago:</strong> {$ped['metodo_pago']}</p>
  <table class="pdx-ad-table"><thead><tr><th>SKU</th><th>Producto</th><th>Cant.</th><th>Unitario</th><th>Subtotal</th></tr></thead><tbody>{$rows}</tbody></table>
  <p style="text-align:right;font-size:16px">Subtotal: <strong>S/ {$ped['subtotal']}</strong> · Envío: <strong>S/ {$ped['costo_envio']}</strong> · Total: <strong>S/ {$ped['total']}</strong></p>
  {$validacionBox}
  <form method="post" action="/admin/portadax/pedidos/{$codE}/estado" class="pdx-ad-form" style="margin-top:16px">
    <input type="hidden" name="form_token" value="{$tok}">
    <div class="pdx-ad-fgrid">
      <label>Estado del pedido (si cambias a Cancelado, repone stock automáticamente)<select name="estado">{$opts}</select></label>
      <label>Referencia de pago (ID Yape / operación pasarela)<input name="referencia_pago" value="{$refE}"></label>
    </div>
    <button type="submit" class="pdx-ad-btn primary">Actualizar estado</button>
  </form>
</div>
HTML;
    return $this->wrap('pedidos', $html);
  }

  public function pedidoEstado(Request $request, $codigo): RedirectResponse {
    if (!$this->verifyCsrf($request)) {
      $this->messenger()->addError('Token inválido.');
      return new RedirectResponse('/admin/portadax/pedidos/' . urlencode((string) $codigo));
    }
    try {
      $store = new StoreService();
      $res = $store->cambiarEstadoPedido(
        (string) $codigo,
        (string) $request->request->get('estado', ''),
        (string) $request->request->get('referencia_pago', ''),
        $this->currentUser()->getAccountName()
      );
      foreach (['render', 'dynamic_page_cache', 'page'] as $cb) { if (\Drupal::hasService('cache.' . $cb)) { \Drupal::service('cache.' . $cb)->deleteAll(); } }
      if (in_array($res['estado'] ?? '', ['PAGADO', 'CANCELADO'], TRUE)) { $pm = $store->getPedido((string) $codigo); if ($pm) { \Drupal\portadax_store\Service\MailNotifier::enviar($pm, $res['estado'] === 'PAGADO' ? 'PAGO_CONFIRMADO' : 'PEDIDO_CANCELADO'); } }
      $this->messenger()->addStatus('Pedido actualizado a: ' . $res['estado'] . '.');
    } catch (\Throwable $e) {
      $this->messenger()->addError($e->getMessage());
    }
    return new RedirectResponse('/admin/portadax/pedidos/' . urlencode((string) $codigo));
  }

  public function integracion(): array {
    $key = StoreService::e((string) \Drupal::state()->get('portadax_store.api_key', ''));
    $html = <<<HTML
<div class="pdx-ad-card">
  <h2>API REST para n8n y Pasarela de Pagos</h2>
  <p>Usa esta clave privada únicamente en credenciales de <strong>n8n</strong> (nunca la pongas en el JavaScript público del navegador).</p>
  <p><strong>Header:</strong> <code>X-Portadax-Key</code><br><strong>Valor:</strong> <code>{$key}</code></p>
  <table class="pdx-ad-table">
    <thead><tr><th>Método</th><th>Endpoint</th><th>Auth</th><th>Uso</th></tr></thead>
    <tbody>
      <tr><td>GET</td><td><code>https://18.214.162.32/api/portadax/productos</code></td><td>Público</td><td>Catálogo, precios y stock en vivo para el chatbot n8n.</td></tr>
      <tr><td>GET</td><td><code>https://18.214.162.32/api/portadax/producto/{id}</code></td><td>Público</td><td>Detalle y stock de una mochila específica.</td></tr>
      <tr><td>GET</td><td><code>https://18.214.162.32/api/portadax/pedido/{codigo}</code></td><td><code>X-Portadax-Key</code> o <code>?token=</code></td><td>Consultar estado de un pedido desde el bot.</td></tr>
      <tr><td>POST</td><td><code>https://18.214.162.32/api/portadax/pedido/{codigo}/estado</code></td><td><code>X-Portadax-Key</code></td><td>Marcar <code>PAGADO</code> o <code>CANCELADO</code> (repone stock) al recibir el webhook de pago en n8n.</td></tr>
    </tbody>
  </table>
  <p style="margin-top:12px">Ejemplo de body JSON para marcar pago confirmado desde n8n:</p>
  <pre style="background:#0f172a;color:#e2e8f0;padding:12px;border-radius:8px;overflow:auto">{"estado":"PAGADO","referencia_pago":"YAPE-987654","origen":"n8n_webhook"}</pre>
</div>
HTML;
    return $this->wrap('integracion', $html);
  }
}
