<?php

namespace Drupal\portadax_store\Service;

class StoreService {

  const UPLOAD_DIR = '/opt/drupal/web/sites/default/files/portadax';
  const UPLOAD_URL = '/sites/default/files/portadax';

  public static function e($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
  }

  public static function money($value): string {
    return 'S/ ' . number_format((float) $value, 2);
  }

  public static function categorias(): array {
    return ['Ejecutiva', 'Urbana', 'Escolar', 'Viaje'];
  }

  public static function estados(): array {
    return [
      'PENDIENTE_PAGO' => ['label' => 'Pendiente de pago', 'color' => '#d97706'],
      'PAGADO' => ['label' => 'Pagado', 'color' => '#059669'],
      'PAGO_SIMULADO' => ['label' => 'Pago de demostración', 'color' => '#6d3f86'],
      'EN_PREPARACION' => ['label' => 'En preparación', 'color' => '#2563eb'],
      'ENVIADO' => ['label' => 'Enviado', 'color' => '#4f46e5'],
      'ENTREGADO' => ['label' => 'Entregado', 'color' => '#047857'],
      'CANCELADO' => ['label' => 'Cancelado', 'color' => '#dc2626'],
    ];
  }

  public static function metodosPago(): array {
    return [
      'YAPE_PLIN' => 'Yape (en espera de autorización)',
    ];
  }

  protected function db() {
    return \Drupal::database();
  }

  public function ensureSchema(): void {
    $schema = $this->db()->schema();

    if (!$schema->tableExists('portadax_productos')) {
      $schema->createTable('portadax_productos', [
        'fields' => [
          'id' => ['type' => 'serial', 'unsigned' => TRUE, 'not null' => TRUE],
          'sku' => ['type' => 'varchar', 'length' => 40, 'not null' => TRUE],
          'nombre' => ['type' => 'varchar', 'length' => 160, 'not null' => TRUE],
          'categoria' => ['type' => 'varchar', 'length' => 60, 'not null' => TRUE, 'default' => 'Urbana'],
          'descripcion' => ['type' => 'text', 'not null' => TRUE],
          'color' => ['type' => 'varchar', 'length' => 60, 'not null' => TRUE, 'default' => ''],
          'capacidad_litros' => ['type' => 'int', 'unsigned' => TRUE, 'not null' => TRUE, 'default' => 20],
          'material' => ['type' => 'varchar', 'length' => 100, 'not null' => TRUE, 'default' => ''],
          'tamano_laptop' => ['type' => 'varchar', 'length' => 40, 'not null' => TRUE, 'default' => ''],
          'precio' => ['type' => 'numeric', 'precision' => 10, 'scale' => 2, 'not null' => TRUE, 'default' => 0],
          'precio_anterior' => ['type' => 'numeric', 'precision' => 10, 'scale' => 2, 'not null' => FALSE],
          'stock_actual' => ['type' => 'int', 'not null' => TRUE, 'default' => 0],
          'stock_minimo' => ['type' => 'int', 'not null' => TRUE, 'default' => 5],
          'imagen_principal' => ['type' => 'varchar', 'length' => 255, 'not null' => TRUE, 'default' => ''],
          'imagenes_json' => ['type' => 'text', 'not null' => FALSE],
          'destacado' => ['type' => 'int', 'size' => 'tiny', 'not null' => TRUE, 'default' => 0],
          'activo' => ['type' => 'int', 'size' => 'tiny', 'not null' => TRUE, 'default' => 1],
          'creado_en' => ['type' => 'int', 'not null' => TRUE, 'default' => 0],
          'actualizado_en' => ['type' => 'int', 'not null' => TRUE, 'default' => 0],
        ],
        'primary key' => ['id'],
        'unique keys' => ['sku' => ['sku']],
      ]);
    }

    if (!$schema->tableExists('portadax_movimientos_stock')) {
      $schema->createTable('portadax_movimientos_stock', [
        'fields' => [
          'id' => ['type' => 'serial', 'unsigned' => TRUE, 'not null' => TRUE],
          'producto_id' => ['type' => 'int', 'unsigned' => TRUE, 'not null' => TRUE],
          'tipo' => ['type' => 'varchar', 'length' => 32, 'not null' => TRUE],
          'cantidad' => ['type' => 'int', 'not null' => TRUE],
          'stock_anterior' => ['type' => 'int', 'not null' => TRUE],
          'stock_nuevo' => ['type' => 'int', 'not null' => TRUE],
          'referencia' => ['type' => 'varchar', 'length' => 80, 'not null' => TRUE, 'default' => ''],
          'motivo' => ['type' => 'varchar', 'length' => 255, 'not null' => TRUE, 'default' => ''],
          'usuario' => ['type' => 'varchar', 'length' => 100, 'not null' => TRUE, 'default' => 'sistema'],
          'creado_en' => ['type' => 'int', 'not null' => TRUE, 'default' => 0],
        ],
        'primary key' => ['id'],
        'indexes' => ['producto_id' => ['producto_id']],
      ]);
    }

    if (!$schema->tableExists('portadax_carrito')) {
      $schema->createTable('portadax_carrito', [
        'fields' => [
          'id' => ['type' => 'serial', 'unsigned' => TRUE, 'not null' => TRUE],
          'cart_token' => ['type' => 'varchar', 'length' => 64, 'not null' => TRUE],
          'producto_id' => ['type' => 'int', 'unsigned' => TRUE, 'not null' => TRUE],
          'cantidad' => ['type' => 'int', 'unsigned' => TRUE, 'not null' => TRUE, 'default' => 1],
          'actualizado_en' => ['type' => 'int', 'not null' => TRUE, 'default' => 0],
        ],
        'primary key' => ['id'],
        'unique keys' => ['token_prod' => ['cart_token', 'producto_id']],
        'indexes' => ['cart_token' => ['cart_token']],
      ]);
    }

    if (!$schema->tableExists('portadax_pedidos')) {
      $schema->createTable('portadax_pedidos', [
        'fields' => [
          'id' => ['type' => 'serial', 'unsigned' => TRUE, 'not null' => TRUE],
          'codigo' => ['type' => 'varchar', 'length' => 40, 'not null' => TRUE],
          'token_consulta' => ['type' => 'varchar', 'length' => 64, 'not null' => TRUE],
          'cliente_nombre' => ['type' => 'varchar', 'length' => 160, 'not null' => TRUE],
          'cliente_documento' => ['type' => 'varchar', 'length' => 20, 'not null' => TRUE, 'default' => ''],
          'cliente_telefono' => ['type' => 'varchar', 'length' => 30, 'not null' => TRUE],
          'cliente_email' => ['type' => 'varchar', 'length' => 160, 'not null' => TRUE],
          'tipo_entrega' => ['type' => 'varchar', 'length' => 30, 'not null' => TRUE, 'default' => 'ENVIO'],
          'ciudad' => ['type' => 'varchar', 'length' => 100, 'not null' => TRUE, 'default' => ''],
          'direccion' => ['type' => 'varchar', 'length' => 255, 'not null' => TRUE, 'default' => ''],
          'referencia' => ['type' => 'varchar', 'length' => 255, 'not null' => TRUE, 'default' => ''],
          'metodo_pago' => ['type' => 'varchar', 'length' => 40, 'not null' => TRUE, 'default' => 'YAPE_PLIN'],
          'referencia_pago' => ['type' => 'varchar', 'length' => 120, 'not null' => TRUE, 'default' => ''],
          'estado' => ['type' => 'varchar', 'length' => 30, 'not null' => TRUE, 'default' => 'PENDIENTE_PAGO'],
          'subtotal' => ['type' => 'numeric', 'precision' => 10, 'scale' => 2, 'not null' => TRUE, 'default' => 0],
          'costo_envio' => ['type' => 'numeric', 'precision' => 10, 'scale' => 2, 'not null' => TRUE, 'default' => 0],
          'total' => ['type' => 'numeric', 'precision' => 10, 'scale' => 2, 'not null' => TRUE, 'default' => 0],
          'notas' => ['type' => 'text', 'not null' => FALSE],
          'creado_en' => ['type' => 'int', 'not null' => TRUE, 'default' => 0],
          'actualizado_en' => ['type' => 'int', 'not null' => TRUE, 'default' => 0],
        ],
        'primary key' => ['id'],
        'unique keys' => ['codigo' => ['codigo']],
        'indexes' => ['estado' => ['estado']],
      ]);
    }

    if (!$schema->tableExists('portadax_pedido_items')) {
      $schema->createTable('portadax_pedido_items', [
        'fields' => [
          'id' => ['type' => 'serial', 'unsigned' => TRUE, 'not null' => TRUE],
          'pedido_id' => ['type' => 'int', 'unsigned' => TRUE, 'not null' => TRUE],
          'producto_id' => ['type' => 'int', 'unsigned' => TRUE, 'not null' => TRUE],
          'sku' => ['type' => 'varchar', 'length' => 40, 'not null' => TRUE],
          'nombre_producto' => ['type' => 'varchar', 'length' => 160, 'not null' => TRUE],
          'precio_unitario' => ['type' => 'numeric', 'precision' => 10, 'scale' => 2, 'not null' => TRUE],
          'cantidad' => ['type' => 'int', 'unsigned' => TRUE, 'not null' => TRUE],
          'subtotal' => ['type' => 'numeric', 'precision' => 10, 'scale' => 2, 'not null' => TRUE],
        ],
        'primary key' => ['id'],
        'indexes' => ['pedido_id' => ['pedido_id']],
      ]);
    }
  }

  protected function writeSvg(string $filename, string $sku, string $nombre, string $vista, string $c1, string $c2, string $bagColor, string $tag): string {
    if (!is_dir(self::UPLOAD_DIR)) {
      mkdir(self::UPLOAD_DIR, 0775, TRUE);
    }
    $path = self::UPLOAD_DIR . '/' . $filename;
    $tNombre = self::e($nombre);
    $tVista = self::e($vista);
    $tSku = self::e($sku);
    $tTag = self::e($tag);

    $extra = '';
    if (strpos($vista, 'Lateral') !== FALSE) {
      $extra = '<rect x="330" y="130" width="140" height="270" rx="46" fill="' . $bagColor . '" stroke="rgba(255,255,255,0.28)" stroke-width="4"/>'
        . '<rect x="448" y="210" width="34" height="145" rx="16" fill="rgba(255,255,255,0.16)"/>'
        . '<path d="M335 160 C275 190 275 340 335 375" fill="none" stroke="rgba(255,255,255,0.35)" stroke-width="18" stroke-linecap="round"/>';
    } elseif (strpos($vista, 'Interior') !== FALSE) {
      $extra = '<rect x="275" y="115" width="250" height="295" rx="34" fill="' . $bagColor . '" stroke="rgba(255,255,255,0.35)" stroke-width="4"/>'
        . '<rect x="305" y="150" width="190" height="145" rx="12" fill="rgba(255,255,255,0.14)" stroke="rgba(255,255,255,0.5)" stroke-width="2.5" stroke-dasharray="8 6"/>'
        . '<rect x="330" y="175" width="140" height="92" rx="8" fill="#0f172a" stroke="#38bdf8" stroke-width="3"/>'
        . '<line x1="315" y1="322" x2="485" y2="322" stroke="rgba(255,255,255,0.3)" stroke-width="3"/>'
        . '<rect x="315" y="340" width="75" height="42" rx="8" fill="rgba(255,255,255,0.18)"/>'
        . '<rect x="405" y="340" width="80" height="42" rx="8" fill="rgba(255,255,255,0.18)"/>';
    } else {
      $extra = '<path d="M350 130 C350 85 450 85 450 130" fill="none" stroke="' . $bagColor . '" stroke-width="18" stroke-linecap="round"/>'
        . '<rect x="285" y="128" width="230" height="285" rx="52" fill="' . $bagColor . '" stroke="rgba(255,255,255,0.32)" stroke-width="4"/>'
        . '<path d="M300 220 Q400 245 500 220" fill="none" stroke="rgba(255,255,255,0.35)" stroke-width="4"/>'
        . '<rect x="315" y="255" width="170" height="118" rx="22" fill="rgba(0,0,0,0.2)" stroke="rgba(255,255,255,0.25)" stroke-width="3"/>'
        . '<line x1="335" y1="286" x2="465" y2="286" stroke="#38bdf8" stroke-width="4" stroke-linecap="round"/>'
        . '<rect x="368" y="168" width="64" height="24" rx="8" fill="rgba(255,255,255,0.2)"/>';
    }

    $svg = <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 540" width="800" height="540">
  <defs>
    <linearGradient id="bg" x1="0%" y1="0%" x2="100%" y2="100%">
      <stop offset="0%" stop-color="{$c1}"/>
      <stop offset="100%" stop-color="{$c2}"/>
    </linearGradient>
  </defs>
  <rect width="800" height="540" fill="url(#bg)"/>
  <circle cx="680" cy="110" r="140" fill="rgba(255,255,255,0.06)"/>
  <circle cx="120" cy="450" r="160" fill="rgba(255,255,255,0.05)"/>
  {$extra}
  <rect x="36" y="34" width="170" height="36" rx="18" fill="rgba(255,255,255,0.16)"/>
  <text x="121" y="57" font-family="Arial, sans-serif" font-size="14" font-weight="bold" fill="#ffffff" text-anchor="middle">{$tTag}</text>
  <text x="400" y="468" font-family="Arial, sans-serif" font-size="28" font-weight="bold" fill="#ffffff" text-anchor="middle">{$tNombre}</text>
  <text x="400" y="498" font-family="Arial, sans-serif" font-size="16" fill="rgba(255,255,255,0.82)" text-anchor="middle">{$tSku} · {$tVista}</text>
</svg>
SVG;
    file_put_contents($path, $svg);
    return self::UPLOAD_URL . '/' . $filename;
  }

  public function seedIfEmpty(): void {
    $count = (int) $this->db()->select('portadax_productos', 'p')->countQuery()->execute()->fetchField();
    if ($count > 0) {
      return;
    }
    $now = time();
    $items = [
      ['PDX-EJE-01', 'portaDAX Ejecutivo Pro 15.6"', 'Ejecutiva', 'Mochila impermeable de oficina con puerto USB externo, respaldo ergonómico acolchado y doble compartimento para laptop.', 'Negro Carbón', 24, 'Oxford 900D impermeable', 'Hasta 15.6"', 189.00, 229.00, 18, 5, 1, '#0f172a', '#1e3a8a', '#1f2937', 'BEST SELLER'],
      ['PDX-URB-02', 'portaDAX Urbana Minimal 20L', 'Urbana', 'Diseño limpio para uso diario y universidad. Bolsillo antirrobo trasero oculto, porta botella térmico y base reforzada.', 'Gris Grafito', 20, 'Poliéster repelente', 'Hasta 14"', 139.00, 169.00, 25, 6, 1, '#1e293b', '#0f766e', '#334155', 'NUEVA COLECCIÓN'],
      ['PDX-VIA-03', 'portaDAX Nomada Viaje 38L', 'Viaje', 'Apertura total tipo maleta 180° aprobada como equipaje de cabina. Correas de compresión laterales y bolsillo de zapatos.', 'Azul Marino', 38, 'Nylon Balístico 1200D', 'Hasta 17"', 259.00, 299.00, 9, 4, 1, '#172554', '#312e81', '#1e40af', 'CABINA 38L'],
      ['PDX-ESC-04', 'portaDAX Campus Plus 28L', 'Escolar', 'Gran capacidad para cuadernos A4, libros y laptop. Costuras reforzadas, reflector frontal nocturno y tirantes anchos.', 'Verde Oliva', 28, 'Lona Ripstop', 'Hasta 15.6"', 119.00, NULL, 30, 8, 0, '#14532d', '#3f6212', '#166534', 'ESCOLAR 28L'],
      ['PDX-EJE-05', 'portaDAX SlimTech Ejecutivo', 'Ejecutiva', 'Perfil ultradelgado de alta protección antigolpes para laptop y tablet, cinta posterior para maleta de ruedas y cierre oculto.', 'Azul Acero', 16, 'Cuero sintético PU + Nylon', 'Hasta 15.6"', 165.00, NULL, 4, 5, 0, '#0c4a6e', '#1e293b', '#075985', 'STOCK LIMITADO'],
      ['PDX-URB-06', 'portaDAX Street Roll-Top', 'Urbana', 'Cierre enrollable expandible de 22L a 28L ideal para clima de lluvia intensa y trayectos diarios en moto o bicicleta.', 'Borgoña Oscuro', 25, 'TPU Sellado impermeable', 'Hasta 15.6"', 175.00, 199.00, 14, 4, 0, '#4c0519', '#1e1b4b', '#881337', 'IMPERMEABLE'],
    ];

    foreach ($items as $it) {
      [$sku, $nombre, $cat, $desc, $color, $cap, $mat, $lap, $precio, $pAnt, $stock, $min, $dest, $c1, $c2, $bag, $tag] = $it;
      $slug = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $sku));
      $imgs = [
        $this->writeSvg($slug . '-frontal.svg', $sku, $nombre, 'Vista frontal', $c1, $c2, $bag, $tag),
        $this->writeSvg($slug . '-lateral.svg', $sku, $nombre, 'Vista Lateral · ' . $cap . 'L', $c2, $c1, $bag, $cap . ' LITROS'),
        $this->writeSvg($slug . '-interior.svg', $sku, $nombre, 'Interior · ' . $lap, '#0f172a', $c1, $bag, 'LAPTOP ' . strtoupper($lap)),
      ];
      $id = (int) $this->db()->insert('portadax_productos')->fields([
        'sku' => $sku,
        'nombre' => $nombre,
        'categoria' => $cat,
        'descripcion' => $desc,
        'color' => $color,
        'capacidad_litros' => $cap,
        'material' => $mat,
        'tamano_laptop' => $lap,
        'precio' => $precio,
        'precio_anterior' => $pAnt,
        'stock_actual' => $stock,
        'stock_minimo' => $min,
        'imagen_principal' => $imgs[0],
        'imagenes_json' => json_encode($imgs, JSON_UNESCAPED_SLASHES),
        'destacado' => $dest,
        'activo' => 1,
        'creado_en' => $now,
        'actualizado_en' => $now,
      ])->execute();

      $this->db()->insert('portadax_movimientos_stock')->fields([
        'producto_id' => $id,
        'tipo' => 'ENTRADA',
        'cantidad' => $stock,
        'stock_anterior' => 0,
        'stock_nuevo' => $stock,
        'referencia' => 'STOCK-INICIAL',
        'motivo' => 'Carga inicial de catálogo portaDAX',
        'usuario' => 'sistema',
        'creado_en' => $now,
      ])->execute();
    }
  }

  public function getImagenesProducto(array $p): array {
    $imgs = [];
    if (!empty($p['imagenes_json'])) {
      $decoded = json_decode((string) $p['imagenes_json'], TRUE);
      if (is_array($decoded)) {
        foreach ($decoded as $u) {
          if (is_string($u) && $u !== '') {
            $imgs[] = $u;
          }
        }
      }
    }
    if (empty($imgs) && !empty($p['imagen_principal'])) {
      $imgs[] = (string) $p['imagen_principal'];
    }
    return array_values(array_unique($imgs));
  }

  public function getProductos(array $filtros = []): array {
    $q = $this->db()->select('portadax_productos', 'p')->fields('p');
    if (!empty($filtros['solo_activos'])) {
      $q->condition('p.activo', 1);
    }
    if (!empty($filtros['solo_destacados'])) {
      $q->condition('p.destacado', 1);
    }
    if (!empty($filtros['categoria']) && in_array($filtros['categoria'], self::categorias(), TRUE)) {
      $q->condition('p.categoria', $filtros['categoria']);
    }
    if (!empty($filtros['q'])) {
      $term = '%' . $this->db()->escapeLike((string) $filtros['q']) . '%';
      $or = $q->orConditionGroup()
        ->condition('p.nombre', $term, 'LIKE')
        ->condition('p.sku', $term, 'LIKE')
        ->condition('p.descripcion', $term, 'LIKE')
        ->condition('p.color', $term, 'LIKE');
      $q->condition($or);
    }
    $orden = $filtros['orden'] ?? 'destacado';
    if ($orden === 'precio_asc') {
      $q->orderBy('p.precio', 'ASC');
    } elseif ($orden === 'precio_desc') {
      $q->orderBy('p.precio', 'DESC');
    } elseif ($orden === 'nuevo') {
      $q->orderBy('p.id', 'DESC');
    } else {
      $q->orderBy('p.destacado', 'DESC')->orderBy('p.id', 'DESC');
    }
    $rows = $q->execute()->fetchAll(\Drupal\Core\Database\Statement\FetchAs::Associative);
    foreach ($rows as &$r) {
      $r['imagenes'] = $this->getImagenesProducto($r);
    }
    return $rows;
  }

  public function getProducto(int $id, bool $soloActivo = FALSE): ?array {
    $q = $this->db()->select('portadax_productos', 'p')->fields('p')->condition('p.id', $id);
    if ($soloActivo) {
      $q->condition('p.activo', 1);
    }
    $row = $q->execute()->fetchAssoc();
    if (!$row) {
      return NULL;
    }
    $row['imagenes'] = $this->getImagenesProducto($row);
    return $row;
  }

  public function guardarProducto(array $data, array $nuevasImagenes, string $usuario): int {
    $id = (int) ($data['id'] ?? 0);
    $now = time();
    $sku = trim((string) ($data['sku'] ?? ''));
    $nombre = trim((string) ($data['nombre'] ?? ''));
    if ($sku === '' || $nombre === '') {
      throw new \InvalidArgumentException('El SKU y el nombre de la mochila son obligatorios.');
    }
    $categoria = in_array($data['categoria'] ?? '', self::categorias(), TRUE) ? $data['categoria'] : 'Urbana';
    $precio = max(0, round((float) ($data['precio'] ?? 0), 2));
    $pAntRaw = trim((string) ($data['precio_anterior'] ?? ''));
    $precioAnt = ($pAntRaw !== '' && (float) $pAntRaw > 0) ? round((float) $pAntRaw, 2) : NULL;
    $stockNuevo = max(0, (int) ($data['stock_actual'] ?? 0));
    $stockMin = max(0, (int) ($data['stock_minimo'] ?? 5));
    $fields = [
      'sku' => substr($sku, 0, 40),
      'nombre' => substr($nombre, 0, 160),
      'categoria' => $categoria,
      'descripcion' => trim((string) ($data['descripcion'] ?? '')),
      'color' => substr(trim((string) ($data['color'] ?? '')), 0, 60),
      'capacidad_litros' => max(1, (int) ($data['capacidad_litros'] ?? 20)),
      'material' => substr(trim((string) ($data['material'] ?? '')), 0, 100),
      'tamano_laptop' => substr(trim((string) ($data['tamano_laptop'] ?? '')), 0, 40),
      'precio' => $precio,
      'precio_anterior' => $precioAnt,
      'stock_actual' => $stockNuevo,
      'stock_minimo' => $stockMin,
      'destacado' => !empty($data['destacado']) ? 1 : 0,
      'activo' => !empty($data['activo']) ? 1 : 0,
      'actualizado_en' => $now,
    ];

    if ($id > 0) {
      $actual = $this->getProducto($id);
      if (!$actual) {
        throw new \RuntimeException('Producto no encontrado.');
      }
      $imgs = $this->getImagenesProducto($actual);
      $quitar = is_array($data['quitar_imagenes'] ?? NULL) ? $data['quitar_imagenes'] : [];
      if (!empty($quitar)) {
        $imgs = array_values(array_diff($imgs, $quitar));
      }
      $imgs = array_values(array_unique(array_merge($imgs, $nuevasImagenes)));
      $fields['imagenes_json'] = json_encode($imgs, JSON_UNESCAPED_SLASHES);
      $fields['imagen_principal'] = $imgs[0] ?? '';

      $this->db()->update('portadax_productos')->fields($fields)->condition('id', $id)->execute();
      $stockAnt = (int) $actual['stock_actual'];
      if ($stockNuevo !== $stockAnt) {
        $this->db()->insert('portadax_movimientos_stock')->fields([
          'producto_id' => $id,
          'tipo' => 'AJUSTE',
          'cantidad' => $stockNuevo - $stockAnt,
          'stock_anterior' => $stockAnt,
          'stock_nuevo' => $stockNuevo,
          'referencia' => 'EDICION-ADMIN',
          'motivo' => 'Actualización desde ficha de producto',
          'usuario' => $usuario,
          'creado_en' => $now,
        ])->execute();
      }
      return $id;
    }

    $fields['imagenes_json'] = json_encode($nuevasImagenes, JSON_UNESCAPED_SLASHES);
    $fields['imagen_principal'] = $nuevasImagenes[0] ?? '';
    $fields['creado_en'] = $now;
    $newId = (int) $this->db()->insert('portadax_productos')->fields($fields)->execute();
    if ($stockNuevo > 0) {
      $this->db()->insert('portadax_movimientos_stock')->fields([
        'producto_id' => $newId,
        'tipo' => 'ENTRADA',
        'cantidad' => $stockNuevo,
        'stock_anterior' => 0,
        'stock_nuevo' => $stockNuevo,
        'referencia' => 'ALTA-PRODUCTO',
        'motivo' => 'Stock inicial al crear producto',
        'usuario' => $usuario,
        'creado_en' => $now,
      ])->execute();
    }
    return $newId;
  }

  public function eliminarProducto(int $id): string {
    $usado = (int) $this->db()->select('portadax_pedido_items', 'i')
      ->condition('i.producto_id', $id)
      ->countQuery()->execute()->fetchField();
    $this->db()->delete('portadax_carrito')->condition('producto_id', $id)->execute();
    if ($usado > 0) {
      $this->db()->update('portadax_productos')
        ->fields(['activo' => 0, 'destacado' => 0, 'actualizado_en' => time()])
        ->condition('id', $id)
        ->execute();
      return 'desactivado';
    }
    $this->db()->delete('portadax_movimientos_stock')->condition('producto_id', $id)->execute();
    $this->db()->delete('portadax_productos')->condition('id', $id)->execute();
    return 'eliminado';
  }

  public function ajustarStock(int $productoId, string $tipo, int $cantidad, string $motivo, string $referencia, string $usuario): array {
    $db = $this->db();
    $tx = $db->startTransaction();
    try {
      $prod = $db->select('portadax_productos', 'p')
        ->fields('p')
        ->condition('p.id', $productoId)
        ->forUpdate()
        ->execute()
        ->fetchAssoc();
      if (!$prod) {
        throw new \RuntimeException('Producto no encontrado.');
      }
      $ant = (int) $prod['stock_actual'];
      if ($tipo === 'ENTRADA') {
        if ($cantidad <= 0) {
          throw new \InvalidArgumentException('La cantidad de entrada debe ser mayor a 0.');
        }
        $nuevo = $ant + $cantidad;
        $delta = $cantidad;
      } elseif ($tipo === 'SALIDA') {
        if ($cantidad <= 0) {
          throw new \InvalidArgumentException('La cantidad de salida debe ser mayor a 0.');
        }
        if ($cantidad > $ant) {
          throw new \RuntimeException('Stock insuficiente para registrar esa salida (disponible: ' . $ant . ').');
        }
        $nuevo = $ant - $cantidad;
        $delta = -$cantidad;
      } elseif ($tipo === 'AJUSTE') {
        if ($cantidad < 0) {
          throw new \InvalidArgumentException('El stock final no puede ser negativo.');
        }
        $nuevo = $cantidad;
        $delta = $nuevo - $ant;
      } else {
        throw new \InvalidArgumentException('Tipo de movimiento inválido.');
      }
      $now = time();
      $db->update('portadax_productos')
        ->fields(['stock_actual' => $nuevo, 'actualizado_en' => $now])
        ->condition('id', $productoId)
        ->execute();
      $db->insert('portadax_movimientos_stock')->fields([
        'producto_id' => $productoId,
        'tipo' => $tipo === 'SALIDA' ? 'AJUSTE' : $tipo,
        'cantidad' => $delta,
        'stock_anterior' => $ant,
        'stock_nuevo' => $nuevo,
        'referencia' => substr(trim($referencia ?: 'MANUAL'), 0, 80),
        'motivo' => substr(trim($motivo ?: 'Ajuste de inventario'), 0, 255),
        'usuario' => substr($usuario, 0, 100),
        'creado_en' => $now,
      ])->execute();
      return ['producto_id' => $productoId, 'stock_anterior' => $ant, 'stock_nuevo' => $nuevo];
    } catch (\Throwable $e) {
      $tx->rollBack();
      throw $e;
    }
  }

  public function getMovimientos(int $limite = 100): array {
    $q = $this->db()->select('portadax_movimientos_stock', 'm');
    $q->join('portadax_productos', 'p', 'p.id = m.producto_id');
    $q->fields('m');
    $q->addField('p', 'sku', 'sku');
    $q->addField('p', 'nombre', 'producto_nombre');
    $q->orderBy('m.id', 'DESC');
    $q->range(0, $limite);
    return $q->execute()->fetchAll(\Drupal\Core\Database\Statement\FetchAs::Associative);
  }

  public function getCart(string $cartToken): array {
    if ($cartToken === '') {
      return ['items' => [], 'cantidad_total' => 0, 'subtotal' => 0.0];
    }
    $q = $this->db()->select('portadax_carrito', 'c');
    $q->join('portadax_productos', 'p', 'p.id = c.producto_id');
    $q->fields('c', ['producto_id', 'cantidad']);
    $q->fields('p', ['sku', 'nombre', 'precio', 'stock_actual', 'imagen_principal', 'activo', 'color', 'capacidad_litros']);
    $q->condition('c.cart_token', $cartToken);
    $q->orderBy('c.id', 'ASC');
    $rows = $q->execute()->fetchAll(\Drupal\Core\Database\Statement\FetchAs::Associative);

    $items = [];
    $totalQty = 0;
    $subtotal = 0.0;
    foreach ($rows as $r) {
      $qty = (int) $r['cantidad'];
      $precio = (float) $r['precio'];
      $sub = round($qty * $precio, 2);
      $stock = (int) $r['stock_actual'];
      $disponible = ((int) $r['activo'] === 1 && $stock >= $qty);
      $items[] = [
        'producto_id' => (int) $r['producto_id'],
        'sku' => $r['sku'],
        'nombre' => $r['nombre'],
        'color' => $r['color'],
        'capacidad_litros' => (int) $r['capacidad_litros'],
        'precio' => $precio,
        'cantidad' => $qty,
        'stock_actual' => $stock,
        'disponible' => $disponible,
        'imagen_principal' => $r['imagen_principal'],
        'subtotal' => $sub,
      ];
      $totalQty += $qty;
      $subtotal += $sub;
    }
    return [
      'items' => $items,
      'cantidad_total' => $totalQty,
      'subtotal' => round($subtotal, 2),
    ];
  }

  public function updateCart(string $cartToken, string $action, int $productoId = 0, int $cantidad = 1): array {
    $db = $this->db();
    $now = time();
    if ($action === 'clear') {
      $db->delete('portadax_carrito')->condition('cart_token', $cartToken)->execute();
      return $this->getCart($cartToken);
    }
    if ($action === 'remove') {
      $db->delete('portadax_carrito')
        ->condition('cart_token', $cartToken)
        ->condition('producto_id', $productoId)
        ->execute();
      return $this->getCart($cartToken);
    }
    $prod = $this->getProducto($productoId, TRUE);
    if (!$prod) {
      throw new \RuntimeException('La mochila seleccionada ya no está disponible.');
    }
    $stock = (int) $prod['stock_actual'];
    if ($stock <= 0) {
      throw new \RuntimeException('Este modelo está agotado por el momento.');
    }
    $existing = (int) $db->select('portadax_carrito', 'c')
      ->fields('c', ['cantidad'])
      ->condition('c.cart_token', $cartToken)
      ->condition('c.producto_id', $productoId)
      ->execute()->fetchField();

    if ($action === 'add') {
      $target = $existing + max(1, $cantidad);
    } elseif ($action === 'update') {
      $target = max(0, $cantidad);
    } else {
      throw new \InvalidArgumentException('Acción de carrito no válida.');
    }
    if ($target === 0) {
      $db->delete('portadax_carrito')
        ->condition('cart_token', $cartToken)
        ->condition('producto_id', $productoId)
        ->execute();
      return $this->getCart($cartToken);
    }
    if ($target > $stock) {
      throw new \RuntimeException('Solo hay ' . $stock . ' unidad(es) disponible(s) de ' . $prod['nombre'] . '.');
    }
    if ($existing > 0) {
      $db->update('portadax_carrito')
        ->fields(['cantidad' => $target, 'actualizado_en' => $now])
        ->condition('cart_token', $cartToken)
        ->condition('producto_id', $productoId)
        ->execute();
    } else {
      $db->insert('portadax_carrito')
        ->fields([
          'cart_token' => $cartToken,
          'producto_id' => $productoId,
          'cantidad' => $target,
          'actualizado_en' => $now,
        ])->execute();
    }
    return $this->getCart($cartToken);
  }

  public function calcularEnvio(string $tipoEntrega, string $ciudad, float $subtotal): float {
    if ($tipoEntrega === 'RECOJO') {
      return 0.00;
    }
    if ($subtotal >= 250.00) {
      return 0.00;
    }
    $c = mb_strtolower(trim($ciudad), 'UTF-8');
    if (strpos($c, 'juliaca') !== FALSE || strpos($c, 'puno') !== FALSE || strpos($c, 'san rom') !== FALSE) {
      return 10.00;
    }
    if (strpos($c, 'lima') !== FALSE) {
      return 15.00;
    }
    return 18.00;
  }

  public function crearPedido(string $cartToken, array $datos): array {
    $nombre = trim((string) ($datos['cliente_nombre'] ?? ''));
    $documento = substr(trim((string) ($datos['cliente_documento'] ?? '')), 0, 20);
    $telefono = trim((string) ($datos['cliente_telefono'] ?? ''));
    $email = trim((string) ($datos['cliente_email'] ?? ''));
    $tipoEntrega = ($datos['tipo_entrega'] ?? 'ENVIO') === 'RECOJO' ? 'RECOJO' : 'ENVIO';
    $ciudad = trim((string) ($datos['ciudad'] ?? ''));
    $direccion = trim((string) ($datos['direccion'] ?? ''));
    $referencia = trim((string) ($datos['referencia'] ?? ''));
    $metodoPago = 'YAPE_PLIN';
    $esPagoDemo = FALSE;
    $notas = trim((string) ($datos['notas'] ?? ''));

    if ($nombre === '' || $telefono === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
      throw new \InvalidArgumentException('Completa tu nombre, teléfono y un correo válido.');
    }
    if ($tipoEntrega === 'ENVIO' && ($ciudad === '' || $direccion === '')) {
      throw new \InvalidArgumentException('Ingresa la ciudad y dirección para el envío.');
    }

    $db = $this->db();
    $tx = $db->startTransaction();
    try {
      $cartRows = $db->select('portadax_carrito', 'c')
        ->fields('c', ['producto_id', 'cantidad'])
        ->condition('c.cart_token', $cartToken)
        ->orderBy('c.producto_id', 'ASC')
        ->execute()
        ->fetchAll(\Drupal\Core\Database\Statement\FetchAs::Associative);

      if (empty($cartRows)) {
        throw new \RuntimeException('Tu carrito está vacío.');
      }

      $subtotal = 0.0;
      $lineas = [];
      foreach ($cartRows as $cr) {
        $pid = (int) $cr['producto_id'];
        $qty = (int) $cr['cantidad'];
        $prod = $db->select('portadax_productos', 'p')
          ->fields('p')
          ->condition('p.id', $pid)
          ->forUpdate()
          ->execute()
          ->fetchAssoc();
        if (!$prod || (int) $prod['activo'] !== 1) {
          throw new \RuntimeException('Un producto de tu carrito ya no está disponible.');
        }
        $stockAnt = (int) $prod['stock_actual'];
        if ($qty <= 0 || $stockAnt < $qty) {
          throw new \RuntimeException('Stock insuficiente para "' . $prod['nombre'] . '" (disponibles: ' . $stockAnt . ').');
        }
        $precio = (float) $prod['precio'];
        $sub = round($precio * $qty, 2);
        $subtotal += $sub;
        $lineas[] = [
          'producto_id' => $pid,
          'sku' => $prod['sku'],
          'nombre' => $prod['nombre'],
          'precio_unitario' => $precio,
          'cantidad' => $qty,
          'subtotal' => $sub,
          'stock_anterior' => $stockAnt,
          'stock_nuevo' => $stockAnt - $qty,
        ];
      }

      $subtotal = round($subtotal, 2);
      $envio = $this->calcularEnvio($tipoEntrega, $ciudad, $subtotal);
      $total = round($subtotal + $envio, 2);
      $now = time();
      $tmpCode = 'TMP-' . bin2hex(random_bytes(8));
      $tokenConsulta = bin2hex(random_bytes(16));

      $pedidoId = (int) $db->insert('portadax_pedidos')->fields([
        'codigo' => $tmpCode,
        'token_consulta' => $tokenConsulta,
        'cliente_nombre' => substr($nombre, 0, 160),
        'cliente_documento' => $documento,
        'cliente_telefono' => substr($telefono, 0, 30),
        'cliente_email' => substr($email, 0, 160),
        'tipo_entrega' => $tipoEntrega,
        'ciudad' => substr($ciudad, 0, 100),
        'direccion' => substr($direccion, 0, 255),
        'referencia' => substr($referencia, 0, 255),
        'metodo_pago' => $metodoPago,
        'referencia_pago' => '',
        'estado' => 'PENDIENTE_PAGO',
        'subtotal' => $subtotal,
        'costo_envio' => $envio,
        'total' => $total,
        'notas' => $notas,
        'creado_en' => $now,
        'actualizado_en' => $now,
      ])->execute();

      $codigo = sprintf('PDX-%s-%04d', date('Y'), $pedidoId);
      $db->update('portadax_pedidos')
        ->fields(['codigo' => $codigo])
        ->condition('id', $pedidoId)
        ->execute();

      foreach ($lineas as $ln) {
        if (!$esPagoDemo) {
          $affected = $db->update('portadax_productos')
            ->expression('stock_actual', 'stock_actual - :qty', [':qty' => $ln['cantidad']])
            ->fields(['actualizado_en' => $now])
            ->condition('id', $ln['producto_id'])
            ->condition('activo', 1)
            ->condition('stock_actual', $ln['cantidad'], '>=')
            ->execute();
          if ($affected === 0) {
            throw new \RuntimeException('No se pudo descontar stock para ' . $ln['nombre'] . '. Intenta de nuevo.');
          }
        }

        $db->insert('portadax_pedido_items')->fields([
          'pedido_id' => $pedidoId,
          'producto_id' => $ln['producto_id'],
          'sku' => $ln['sku'],
          'nombre_producto' => $ln['nombre'],
          'precio_unitario' => $ln['precio_unitario'],
          'cantidad' => $ln['cantidad'],
          'subtotal' => $ln['subtotal'],
        ])->execute();

        if (!$esPagoDemo) {
          $db->insert('portadax_movimientos_stock')->fields([
            'producto_id' => $ln['producto_id'],
            'tipo' => 'SALIDA_VENTA',
            'cantidad' => -$ln['cantidad'],
            'stock_anterior' => $ln['stock_anterior'],
            'stock_nuevo' => $ln['stock_nuevo'],
            'referencia' => $codigo,
            'motivo' => 'Reserva/venta por pedido web',
            'usuario' => 'tienda_web',
            'creado_en' => $now,
          ])->execute();
        }
      }

      $db->delete('portadax_carrito')->condition('cart_token', $cartToken)->execute();

      return [
        'codigo' => $codigo,
        'token' => $tokenConsulta,
        'estado' => 'PENDIENTE_PAGO',
        'subtotal' => $subtotal,
        'costo_envio' => $envio,
        'total' => $total,
      ];
    } catch (\Throwable $e) {
      $tx->rollBack();
      throw $e;
    }
  }

  public function getPedido(string $codigo): ?array {
    $pedido = $this->db()->select('portadax_pedidos', 'p')
      ->fields('p')
      ->condition('p.codigo', $codigo)
      ->execute()->fetchAssoc();
    if (!$pedido) {
      return NULL;
    }
    $items = $this->db()->select('portadax_pedido_items', 'i')
      ->fields('i')
      ->condition('i.pedido_id', (int) $pedido['id'])
      ->orderBy('i.id', 'ASC')
      ->execute()->fetchAll(\Drupal\Core\Database\Statement\FetchAs::Associative);
    $pedido['items'] = $items;
    return $pedido;
  }

  public function simularPago(string $codigo, string $tokenConsulta): array {
    if ($codigo === '' || $tokenConsulta === '') {
      throw new \InvalidArgumentException('El enlace del pedido no es válido.');
    }
    $db = $this->db();
    $tx = $db->startTransaction();
    try {
      $pedido = $db->select('portadax_pedidos', 'p')
        ->fields('p')
        ->condition('p.codigo', $codigo)
        ->forUpdate()
        ->execute()->fetchAssoc();
      if (!$pedido || !hash_equals((string) $pedido['token_consulta'], $tokenConsulta)) {
        throw new \InvalidArgumentException('No se pudo validar el pedido.');
      }
      if (!in_array((string) $pedido['metodo_pago'], ['DEMO_TARJETA', 'DEMO_YAPE'], TRUE)) {
        throw new \InvalidArgumentException('Este pedido no usa el simulador de pagos.');
      }
      if ((string) $pedido['estado'] !== 'PENDIENTE_PAGO') {
        throw new \InvalidArgumentException('Este pedido ya no está pendiente de pago.');
      }
      $items = $db->select('portadax_pedido_items', 'i')
        ->fields('i')
        ->condition('i.pedido_id', (int) $pedido['id'])
        ->orderBy('i.producto_id', 'ASC')
        ->execute()->fetchAll(\Drupal\Core\Database\Statement\FetchAs::Associative);
      $now = time();
      foreach ($items as $item) {
        $product = $db->select('portadax_productos', 'p')
          ->fields('p')
          ->condition('p.id', (int) $item['producto_id'])
          ->forUpdate()
          ->execute()->fetchAssoc();
        $quantity = (int) $item['cantidad'];
        if (!$product || (int) $product['activo'] !== 1 || (int) $product['stock_actual'] < $quantity) {
          throw new \RuntimeException('El stock cambió mientras el pedido esperaba el pago. Vuelve al catálogo para revisar disponibilidad.');
        }
        $stockBefore = (int) $product['stock_actual'];
        $stockAfter = $stockBefore - $quantity;
        $affected = $db->update('portadax_productos')
          ->fields(['stock_actual' => $stockAfter, 'actualizado_en' => $now])
          ->condition('id', (int) $item['producto_id'])
          ->condition('activo', 1)
          ->condition('stock_actual', $quantity, '>=')
          ->execute();
        if ($affected === 0) {
          throw new \RuntimeException('El stock cambió durante la demostración. Vuelve al catálogo e inténtalo otra vez.');
        }
        $db->insert('portadax_movimientos_stock')->fields([
          'producto_id' => (int) $item['producto_id'],
          'tipo' => 'SALIDA_VENTA',
          'cantidad' => -$quantity,
          'stock_anterior' => $stockBefore,
          'stock_nuevo' => $stockAfter,
          'referencia' => $codigo,
          'motivo' => 'Salida de inventario por pago simulado de demostración',
          'usuario' => 'simulador_web',
          'creado_en' => $now,
        ])->execute();
      }
      $referencia = 'DEMO-' . strtoupper(bin2hex(random_bytes(5)));
      $db->update('portadax_pedidos')
        ->fields([
          'estado' => 'PAGO_SIMULADO',
          'referencia_pago' => $referencia,
          'actualizado_en' => $now,
        ])
        ->condition('id', (int) $pedido['id'])
        ->execute();
      return [
        'codigo' => $codigo,
        'estado' => 'PAGO_SIMULADO',
        'referencia' => $referencia,
        'real' => FALSE,
      ];
    }
    catch (\Throwable $e) {
      $tx->rollBack();
      throw $e;
    }
  }

  public function getPedidos(string $estado = ''): array {
    $q = $this->db()->select('portadax_pedidos', 'p')->fields('p');
    if ($estado !== '' && array_key_exists($estado, self::estados())) {
      $q->condition('p.estado', $estado);
    }
    $q->orderBy('p.id', 'DESC');
    return $q->execute()->fetchAll(\Drupal\Core\Database\Statement\FetchAs::Associative);
  }

  public function cambiarEstadoPedido(string $codigo, string $nuevoEstado, string $refPago, string $usuario): array {
    if (!array_key_exists($nuevoEstado, self::estados())) {
      throw new \InvalidArgumentException('Estado de pedido no válido.');
    }
    $db = $this->db();
    $tx = $db->startTransaction();
    try {
      $pedido = $db->select('portadax_pedidos', 'p')
        ->fields('p')
        ->condition('p.codigo', $codigo)
        ->forUpdate()
        ->execute()->fetchAssoc();
      if (!$pedido) {
        throw new \RuntimeException('Pedido no encontrado.');
      }
      $anterior = (string) $pedido['estado'];
      $esPedidoDemo = in_array((string) $pedido['metodo_pago'], ['DEMO_TARJETA', 'DEMO_YAPE'], TRUE);
      $stockFueDescontado = !$esPedidoDemo || $anterior === 'PAGO_SIMULADO';
      $items = $db->select('portadax_pedido_items', 'i')
        ->fields('i')
        ->condition('i.pedido_id', (int) $pedido['id'])
        ->orderBy('i.producto_id', 'ASC')
        ->execute()->fetchAll(\Drupal\Core\Database\Statement\FetchAs::Associative);
      $now = time();

      if ($anterior !== 'CANCELADO' && $nuevoEstado === 'CANCELADO' && $stockFueDescontado) {
        foreach ($items as $it) {
          $prod = $db->select('portadax_productos', 'p')->fields('p')->condition('p.id', (int) $it['producto_id'])->forUpdate()->execute()->fetchAssoc();
          if ($prod) {
            $sAnt = (int) $prod['stock_actual'];
            $sNew = $sAnt + (int) $it['cantidad'];
            $db->update('portadax_productos')->fields(['stock_actual' => $sNew, 'actualizado_en' => $now])->condition('id', (int) $it['producto_id'])->execute();
            $db->insert('portadax_movimientos_stock')->fields([
              'producto_id' => (int) $it['producto_id'],
              'tipo' => 'DEVOLUCION',
              'cantidad' => (int) $it['cantidad'],
              'stock_anterior' => $sAnt,
              'stock_nuevo' => $sNew,
              'referencia' => $codigo,
              'motivo' => 'Reposición por cancelación de pedido',
              'usuario' => $usuario,
              'creado_en' => $now,
            ])->execute();
          }
        }
      } elseif ($anterior === 'CANCELADO' && $nuevoEstado !== 'CANCELADO' && (!$esPedidoDemo || $nuevoEstado === 'PAGO_SIMULADO')) {
        foreach ($items as $it) {
          $prod = $db->select('portadax_productos', 'p')->fields('p')->condition('p.id', (int) $it['producto_id'])->forUpdate()->execute()->fetchAssoc();
          $qty = (int) $it['cantidad'];
          if (!$prod || (int) $prod['stock_actual'] < $qty) {
            throw new \RuntimeException('No hay stock suficiente para reactivar ' . $it['nombre_producto'] . '.');
          }
          $sAnt = (int) $prod['stock_actual'];
          $sNew = $sAnt - $qty;
          $db->update('portadax_productos')->fields(['stock_actual' => $sNew, 'actualizado_en' => $now])->condition('id', (int) $it['producto_id'])->execute();
          $db->insert('portadax_movimientos_stock')->fields([
            'producto_id' => (int) $it['producto_id'],
            'tipo' => 'SALIDA_VENTA',
            'cantidad' => -$qty,
            'stock_anterior' => $sAnt,
            'stock_nuevo' => $sNew,
            'referencia' => $codigo,
            'motivo' => 'Reactivación de pedido cancelado',
            'usuario' => $usuario,
            'creado_en' => $now,
          ])->execute();
        }
      }

      $upd = ['estado' => $nuevoEstado, 'actualizado_en' => $now];
      if ($refPago !== '') {
        $upd['referencia_pago'] = substr($refPago, 0, 120);
      }
      $db->update('portadax_pedidos')->fields($upd)->condition('id', (int) $pedido['id'])->execute();
      return ['codigo' => $codigo, 'estado_anterior' => $anterior, 'estado' => $nuevoEstado];
    } catch (\Throwable $e) {
      $tx->rollBack();
      throw $e;
    }
  }

  public function getDashboardStats(): array {
    $prods = $this->getProductos(['solo_activos' => TRUE]);
    $unidades = 0;
    $stockBajo = [];
    foreach ($prods as $p) {
      $st = (int) $p['stock_actual'];
      $unidades += $st;
      if ($st <= (int) $p['stock_minimo']) {
        $stockBajo[] = $p;
      }
    }
    $pedidos = $this->getPedidos();
    $pendientes = 0;
    $ingresosPagados = 0.0;
    foreach ($pedidos as $ped) {
      if ($ped['estado'] === 'PENDIENTE_PAGO') {
        $pendientes++;
      }
      if (in_array($ped['estado'], ['PAGADO', 'EN_PREPARACION', 'ENVIADO', 'ENTREGADO'], TRUE)) {
        $ingresosPagados += (float) $ped['total'];
      }
    }
    return [
      'productos_activos' => count($prods),
      'unidades_stock' => $unidades,
      'stock_bajo' => $stockBajo,
      'total_pedidos' => count($pedidos),
      'pendientes_pago' => $pendientes,
      'ingresos_pagados' => round($ingresosPagados, 2),
      'ultimos_pedidos' => array_slice($pedidos, 0, 6),
    ];
  }
}
