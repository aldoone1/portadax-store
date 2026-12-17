<?php

namespace Drupal\portadax_store\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\portadax_store\Service\StoreService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class TiendaController extends ControllerBase {

  protected function renderPage(string $title, string $content, int $cartCount, string $active = 'tienda'): Response {
    $t = StoreService::e($title);
    $aInicio = $active === 'inicio' ? 'active' : '';
    $aTienda = $active === 'tienda' ? 'active' : '';
    $aContacto = $active === 'contacto' ? 'active' : '';
    $aCarrito = $active === 'carrito' ? 'active' : '';
    $accountLinks = '';
    $adminLink = '';
    $account = $this->currentUser();
    if ($account->isAuthenticated()) {
      $displayName = StoreService::e($account->getDisplayName());
      $accountUrl = '/user/' . (int) $account->id();
      $logoutUrl = \Drupal\Core\Url::fromRoute('user.logout', [
        'token' => \Drupal::csrfToken()->get('user.logout'),
      ])->toString();
      $accountLinks = '<span class="pdx-account-greeting">Hola, ' . $displayName . '</span><a class="pdx-account-link" href="' . StoreService::e($accountUrl) . '">Mi cuenta</a><a class="pdx-account-link" href="' . StoreService::e($logoutUrl) . '">Salir</a>';
    }
    else {
      $accountLinks = '<a class="pdx-account-link" href="/user/login">Entrar</a><a class="pdx-account-create" href="/user/register">Crear cuenta</a>';
    }
    if ($account->hasPermission('administer site configuration')) {
      $adminLink = '<a href="/admin/portadax">Panel</a>';
    }
    $html = <<<HTML
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>{$t} · portaDAX</title>
  <meta name="theme-color" content="#171719">
  <meta name="description" content="Mochilas PORTA para estudiar, trabajar y viajar. Catálogo con stock actualizado y atención por WhatsApp.">
  <link rel="stylesheet" href="/modules/custom/portadax_store/css/store.css?v=5">
</head>
<body>
  <a class="pdx-skip-link" href="#contenido">Saltar al contenido</a>
  <div class="pdx-topbar">PORTA original · Envíos a todo el Perú · Atención directa por WhatsApp</div>
  <header class="pdx-header">
    <div class="pdx-container pdx-nav">
      <a class="pdx-brand" href="/" aria-label="DAX Mochilas PORTA, inicio"><span class="pdx-brand-mark" aria-hidden="true">D</span><span class="pdx-brand-copy"><strong>DAX</strong><small>MOCHILAS PORTA</small></span></a>
      <button class="pdx-mobile-toggle" type="button" aria-label="Abrir menú" aria-expanded="false" aria-controls="pdx-main-nav">☰</button>
      <nav class="pdx-links" id="pdx-main-nav" aria-label="Navegación principal">
        <a href="/" class="{$aInicio}">Inicio</a>
        <a href="/tienda" class="{$aTienda}">Mochilas</a>
        <a href="/contacto" class="{$aContacto}">Contacto</a>
        {$adminLink}
        <div class="pdx-mobile-nav-extra"><a class="pdx-nav-whatsapp" href="https://wa.me/51900702959" target="_blank" rel="noopener noreferrer">WhatsApp</a>{$accountLinks}</div>
      </nav>
      <div class="pdx-nav-actions">
        <a class="pdx-nav-whatsapp" href="https://wa.me/51900702959" target="_blank" rel="noopener noreferrer">WhatsApp</a>
        {$accountLinks}
        <a href="/tienda/carrito" class="pdx-cart-btn {$aCarrito}" aria-label="Mi cesta, {$cartCount} productos">Mi cesta <span id="pdx-cart-count" class="pdx-badge">{$cartCount}</span></a>
      </div>
    </div>
  </header>
  <main class="pdx-main" id="contenido">
    <div id="pdx-toast" class="pdx-toast" hidden></div>
    {$content}
  </main>
  <footer class="pdx-footer">
    <div class="pdx-container pdx-footer-grid">
      <div>
        <strong>DAX · Mochilas PORTA</strong>
        <p>Modelos para estudiar, trabajar y viajar. Atención desde Juliaca, Puno.</p>
      </div>
      <div>
        <strong>Explora</strong>
        <p class="pdx-footer-nav"><a href="/">Inicio</a><a href="/tienda">Mochilas</a><a href="/contacto">Contacto</a><a href="/tienda/carrito">Mi cesta</a></p>
      </div>
      <div><strong>Hablemos</strong><p><a href="https://wa.me/51900702959" target="_blank" rel="noopener noreferrer">WhatsApp · 900 702 959</a></p></div>
    </div>
  </footer>
  <div id="pdx-chat-widget-slot"></div>
  <script src="/modules/custom/portadax_store/js/store.js?v=5" defer></script>
</body>
</html>
HTML;
    return new Response($html, 200, [
      'Content-Type' => 'text/html; charset=UTF-8',
      'Cache-Control' => 'no-store, no-cache, must-revalidate',
    ]);
  }

  public function inicio(Request $request): Response {
    $store = new StoreService();
    $cart = $store->getCart((string) $request->cookies->get('pdx_cart', ''));
    $destacados = $store->getProductos(['solo_activos' => TRUE, 'solo_destacados' => TRUE]);
    if (empty($destacados)) {
      $destacados = $store->getProductos(['solo_activos' => TRUE, 'orden' => 'nuevo']);
    }
    $principal = $destacados[0] ?? NULL;
    $heroImage = $principal ? StoreService::e($principal['imagen_principal']) : '';
    $heroAlt = $principal ? StoreService::e($principal['nombre']) : 'Colección de mochilas DAX';
    $hero = <<<HTML
<section class="pdx-home-hero">
  <div class="pdx-home-copy">
    <span class="pdx-eyebrow">DAX · Distribuidor PORTA en Juliaca</span>
    <h1>Lleva tu mundo <span class="pdx-highlight">contigo.</span></h1>
    <p>Mochilas hechas para acompañar tus clases, tu trabajo y cada viaje. Encuentra el espacio y el estilo que van contigo.</p>
    <div class="pdx-home-actions">
      <a class="pdx-btn pdx-btn-primary" href="/tienda">Descubrir mochilas <span aria-hidden="true">→</span></a>
      <a class="pdx-btn pdx-btn-ghost" href="https://wa.me/51900702959" target="_blank" rel="noopener noreferrer">Consultar por WhatsApp</a>
    </div>
  </div>
  <div class="pdx-home-visual">
HTML;
    if ($heroImage !== '') {
      $hero .= '<img src="' . $heroImage . '" alt="' . $heroAlt . '" fetchpriority="high">';
    }
    else {
      $hero .= '<span class="pdx-home-mark" aria-hidden="true">DAX</span>';
    }
    $hero .= "\n  </div>\n</section>";

    $categories = '';
    foreach (StoreService::categorias() as $category) {
      $label = StoreService::e($category);
      $url = '/tienda?categoria=' . rawurlencode($category);
      $categories .= '<a class="pdx-home-cat" href="' . StoreService::e($url) . '"><strong>' . $label . '</strong><span>Explorar modelos →</span></a>';
    }

    $productCards = '';
    foreach (array_slice($destacados, 0, 4) as $product) {
      $id = (int) $product['id'];
      $name = StoreService::e($product['nombre']);
      $image = StoreService::e($product['imagen_principal']);
      $category = StoreService::e($product['categoria']);
      $price = StoreService::money($product['precio']);
      $stock = (int) $product['stock_actual'];
      $stockBadge = $stock > 0 ? '<span class="pdx-stock ok">Disponible</span>' : '<span class="pdx-stock out">Sin stock</span>';
      $buyButton = $stock > 0
        ? '<button class="pdx-btn pdx-btn-primary pdx-btn-block js-add-cart" data-id="' . $id . '">Agregar a mi cesta</button>'
        : '<button class="pdx-btn pdx-btn-block" disabled>Sin stock</button>';
      $productCards .= <<<HTML
<article class="pdx-card">
  <a class="pdx-card-img" href="/tienda/producto/{$id}">{$stockBadge}<img src="{$image}" alt="{$name}" loading="lazy"></a>
  <div class="pdx-card-body"><div class="pdx-meta">{$category}</div><h3><a href="/tienda/producto/{$id}">{$name}</a></h3><div class="pdx-price-row"><strong>{$price}</strong></div>{$buyButton}</div>
</article>
HTML;
    }
    if ($productCards === '') {
      $productCards = '<p class="pdx-empty">Estamos preparando el catálogo. Escríbenos por WhatsApp y te ayudamos.</p>';
    }

    $body = $hero . <<<HTML
<section class="pdx-benefits" aria-label="Ventajas de comprar en DAX">
  <div class="pdx-benefit"><span class="pdx-benefit-icon" aria-hidden="true">◇</span><b>Distribuidor PORTA</b><span>Modelos originales para cada día.</span></div>
  <div class="pdx-benefit"><span class="pdx-benefit-icon" aria-hidden="true">▣</span><b>Stock visible</b><span>Consulta disponibilidad antes de comprar.</span></div>
  <div class="pdx-benefit"><span class="pdx-benefit-icon" aria-hidden="true">◌</span><b>Atención cercana</b><span>Estamos en Juliaca y respondemos por WhatsApp.</span></div>
</section>
<section class="pdx-container pdx-home-section">
  <div class="pdx-section-heading"><div><span class="pdx-kicker">Encuentra tu estilo</span><h2>Una mochila para cada camino</h2></div><a class="pdx-back" href="/tienda">Ver toda la colección →</a></div>
  <div class="pdx-home-cats">{$categories}</div>
</section>
<section class="pdx-container pdx-home-section">
  <div class="pdx-section-heading"><div><span class="pdx-kicker">Selección DAX</span><h2>Modelos destacados</h2></div><a class="pdx-back" href="/tienda">Explorar catálogo →</a></div>
  <div class="pdx-grid pdx-home-products">{$productCards}</div>
</section>
<section class="pdx-home-cta"><div><h2>¿Buscas un modelo en particular?</h2><p>Cuéntanos qué necesitas y te ayudamos a elegir.</p></div><a class="pdx-btn pdx-btn-primary" href="/contacto">Hablemos →</a></section>
HTML;
    return $this->renderPage('Inicio', $body, (int) $cart['cantidad_total'], 'inicio');
  }

  public function contacto(Request $request): Response {
    $okMessage = '';
    $errorMessage = '';
    $token = \Drupal::csrfToken()->get('portadax_contact');
    if ($request->isMethod('POST')) {
      $name = trim((string) $request->request->get('nombre', ''));
      $email = trim((string) $request->request->get('correo', ''));
      $phone = trim((string) $request->request->get('telefono', ''));
      $topic = (string) $request->request->get('tema', '');
      $message = trim((string) $request->request->get('mensaje', ''));
      $honeypot = trim((string) $request->request->get('sitio_web', ''));
      $csrf = (string) $request->request->get('form_token', '');
      $topics = [
        'consulta' => 'Consulta',
        'pedido' => 'Pedido',
        'reclamo' => 'Reclamo o devolución',
        'otro' => 'Otro tema',
      ];
      $flood = \Drupal::service('flood');

      if ($honeypot !== '') {
        $okMessage = 'Gracias. Recibimos tu mensaje.';
      }
      elseif (!\Drupal::csrfToken()->validate($csrf, 'portadax_contact')) {
        $errorMessage = 'El formulario venció. Recarga la página e inténtalo otra vez.';
      }
      elseif ($name === '' || mb_strlen($name) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL) || !isset($topics[$topic]) || mb_strlen($message) < 10 || mb_strlen($message) > 2000) {
        $errorMessage = 'Revisa tu nombre, correo, tema y mensaje (de 10 a 2000 caracteres).';
      }
      elseif (!$flood->isAllowed('portadax_contact', 5, 3600, (string) $request->getClientIp())) {
        $errorMessage = 'Por seguridad, espera un momento antes de enviar otro mensaje.';
      }
      else {
        $flood->register('portadax_contact', 3600, (string) $request->getClientIp());
        $subject = 'Contacto de la tienda DAX · ' . $topics[$topic];
        $mailBody = "Nuevo mensaje desde el formulario de contacto DAX\n\nNombre: {$name}\nCorreo: {$email}\nTeléfono: {$phone}\nTema: {$topics[$topic]}\n\nMensaje:\n{$message}";
        $mail = \Drupal::service('plugin.manager.mail')->mail('system', 'mail', 'herssonarnold@gmail.com', 'es', [
          'subject' => $subject,
          'message' => $mailBody,
        ], $email, TRUE);
        if (!empty($mail['result'])) {
          $okMessage = 'Tu mensaje fue enviado. Te responderemos pronto.';
        }
        else {
          $errorMessage = 'No pudimos enviar el correo en este momento. Puedes escribirnos directamente por WhatsApp.';
        }
      }
    }
    $okHtml = $okMessage !== '' ? '<div class="pdx-demo-status success" role="status">' . StoreService::e($okMessage) . '</div>' : '';
    $errorHtml = $errorMessage !== '' ? '<div class="pdx-alert-err" role="alert">' . StoreService::e($errorMessage) . '</div>' : '';
    $body = <<<HTML
<section class="pdx-container pdx-section">
  <div class="pdx-contact-hero"><span class="pdx-eyebrow">Estamos para ayudarte</span><h1>Hablemos de lo que necesitas.</h1><p>Consultas, pedidos o una mano para elegir tu próxima mochila. Escríbenos y te responderemos.</p><a class="pdx-btn pdx-btn-primary" href="https://wa.me/51900702959" target="_blank" rel="noopener noreferrer">Abrir WhatsApp · 900 702 959</a></div>
  <div class="pdx-contact-grid">
    <aside class="pdx-contact-card"><span class="pdx-kicker">Atención DAX</span><h2>Contacto directo</h2><div class="pdx-contact-item"><b>WhatsApp</b><span><a href="https://wa.me/51900702959" target="_blank" rel="noopener noreferrer">+51 900 702 959</a></span></div><div class="pdx-contact-item"><b>Correo</b><span><a href="mailto:herssonarnold@gmail.com">herssonarnold@gmail.com</a></span></div><div class="pdx-contact-item"><b>Visítanos</b><span>Juliaca, Puno · Perú</span></div></aside>
    <section class="pdx-contact-card"><h2>Envíanos un mensaje</h2><p>Los campos con asterisco son obligatorios. No envíes datos de tarjetas ni contraseñas.</p>{$okHtml}{$errorHtml}
      <form class="pdx-contact-form" action="/contacto" method="post">
        <input type="hidden" name="form_token" value="{$token}">
        <label>Nombre completo *<input name="nombre" required maxlength="100" autocomplete="name"></label>
        <label>Correo electrónico *<input name="correo" type="email" required maxlength="160" autocomplete="email"></label>
        <label>Teléfono / WhatsApp<input name="telefono" type="tel" maxlength="30" autocomplete="tel"></label>
        <label>¿Sobre qué nos escribes? *<select name="tema" required><option value="">Elige un tema</option><option value="consulta">Consulta</option><option value="pedido">Mi pedido</option><option value="reclamo">Reclamo o devolución</option><option value="otro">Otro tema</option></select></label>
        <label>Mensaje *<textarea name="mensaje" rows="5" required minlength="10" maxlength="2000" placeholder="Cuéntanos cómo podemos ayudarte"></textarea></label>
        <label class="pdx-form-honeypot" aria-hidden="true">Deja este campo vacío<input name="sitio_web" tabindex="-1" autocomplete="off"></label>
        <button class="pdx-btn pdx-btn-primary" type="submit">Enviar mensaje</button>
      </form>
    </section>
  </div>
</section>
HTML;
    $cart = (new StoreService())->getCart((string) $request->cookies->get('pdx_cart', ''));
    return $this->renderPage('Contacto', $body, (int) $cart['cantidad_total'], 'contacto');
  }

  public function catalogo(Request $request): Response {
    $vista = (string) $request->query->get('vista', '');
    if ($vista === 'contacto') {
      return $this->contacto($request);
    }
    if ($vista === 'inicio' || $request->getPathInfo() === '/') {
      return $this->inicio($request);
    }
    $store = new StoreService();
    $cart = $store->getCart((string) $request->cookies->get('pdx_cart', ''));
    $cat = (string) $request->query->get('categoria', '');
    $q = trim((string) $request->query->get('q', ''));
    $orden = (string) $request->query->get('orden', 'destacado');

    $destacados = $store->getProductos(['solo_activos' => TRUE, 'solo_destacados' => TRUE]);
    $productos = $store->getProductos(['solo_activos' => TRUE, 'categoria' => $cat, 'q' => $q, 'orden' => $orden]);

    // Hero carousel
    $heroHtml = '';
    if (!empty($destacados) && $cat === '' && $q === '') {
      $slides = '';
      $dots = '';
      foreach ($destacados as $idx => $d) {
        $active = $idx === 0 ? ' is-active' : '';
        $img = StoreService::e($d['imagen_principal']);
        $nom = StoreService::e($d['nombre']);
        $desc = StoreService::e($d['descripcion']);
        $precio = StoreService::money($d['precio']);
        $stock = (int) $d['stock_actual'];
        $stockTxt = $stock > 0 ? ($stock . ' disponibles') : 'Agotado';
        $id = (int) $d['id'];
        $catD = StoreService::e($d['categoria']);
        $disabled = $stock <= 0 ? 'disabled' : '';
        $btnTxt = $stock > 0 ? 'Agregar al carrito' : 'Sin stock';
        $slides .= <<<HTML
<div class="pdx-slide{$active}" data-slide="{$idx}">
  <div class="pdx-slide-copy">
    <span class="pdx-pill">{$catD} · {$stockTxt}</span>
    <h1>{$nom}</h1>
    <p>{$desc}</p>
    <div class="pdx-slide-price">{$precio}</div>
    <div class="pdx-slide-actions">
      <button class="pdx-btn pdx-btn-primary js-add-cart" data-id="{$id}" {$disabled}>{$btnTxt}</button>
      <a class="pdx-btn pdx-btn-ghost" href="/tienda/producto/{$id}">Ver galería</a>
    </div>
  </div>
  <div class="pdx-slide-media">
    <img src="{$img}" alt="{$nom}">
  </div>
</div>
HTML;
        $dots .= '<button class="pdx-dot' . $active . '" data-dot="' . $idx . '" aria-label="Slide ' . ($idx + 1) . '"></button>';
      }
      $heroHtml = <<<HTML
<section class="pdx-container">
  <div class="pdx-carousel" data-autoplay="5000">
    <div class="pdx-slides">{$slides}</div>
    <button class="pdx-car-nav prev" type="button" aria-label="Anterior">‹</button>
    <button class="pdx-car-nav next" type="button" aria-label="Siguiente">›</button>
    <div class="pdx-dots">{$dots}</div>
  </div>
</section>
HTML;
    }

    // Filters
    $catButtons = '<a class="pdx-chip ' . ($cat === '' ? 'active' : '') . '" href="/tienda">Todas</a>';
    foreach (StoreService::categorias() as $c) {
      $cE = StoreService::e($c);
      $cls = $cat === $c ? 'active' : '';
      $catButtons .= '<a class="pdx-chip ' . $cls . '" href="/tienda?categoria=' . urlencode($c) . '">' . $cE . '</a>';
    }
    $qE = StoreService::e($q);
    $sDest = $orden === 'destacado' ? 'selected' : '';
    $sAsc = $orden === 'precio_asc' ? 'selected' : '';
    $sDesc = $orden === 'precio_desc' ? 'selected' : '';
    $sNew = $orden === 'nuevo' ? 'selected' : '';

    // Grid
    $cards = '';
    foreach ($productos as $p) {
      $id = (int) $p['id'];
      $nom = StoreService::e($p['nombre']);
      $sku = StoreService::e($p['sku']);
      $catP = StoreService::e($p['categoria']);
      $lap = StoreService::e($p['tamano_laptop']);
      $cap = (int) $p['capacidad_litros'];
      $img = StoreService::e($p['imagen_principal']);
      $stock = (int) $p['stock_actual'];
      $min = (int) $p['stock_minimo'];
      $precio = StoreService::money($p['precio']);
      $antHtml = ($p['precio_anterior'] !== NULL && (float) $p['precio_anterior'] > (float) $p['precio'])
        ? '<span class="pdx-old-price">' . StoreService::money($p['precio_anterior']) . '</span>' : '';
      if ($stock <= 0) {
        $badge = '<span class="pdx-stock out">Agotado</span>';
        $btn = '<button class="pdx-btn pdx-btn-block" disabled>Agotado</button>';
      } elseif ($stock <= $min) {
        $badge = '<span class="pdx-stock low">¡Últimas ' . $stock . '!</span>';
        $btn = '<button class="pdx-btn pdx-btn-primary pdx-btn-block js-add-cart" data-id="' . $id . '">Agregar al carrito</button>';
      } else {
        $badge = '<span class="pdx-stock ok">Stock: ' . $stock . '</span>';
        $btn = '<button class="pdx-btn pdx-btn-primary pdx-btn-block js-add-cart" data-id="' . $id . '">Agregar al carrito</button>';
      }
      $cards .= <<<HTML
<article class="pdx-card">
  <a class="pdx-card-img" href="/tienda/producto/{$id}">
    {$badge}
    <img src="{$img}" alt="{$nom}" loading="lazy">
  </a>
  <div class="pdx-card-body">
    <div class="pdx-meta">{$catP} · {$sku}</div>
    <h3><a href="/tienda/producto/{$id}">{$nom}</a></h3>
    <div class="pdx-specs">{$cap}L · Laptop {$lap}</div>
    <div class="pdx-price-row"><strong>{$precio}</strong>{$antHtml}</div>
    {$btn}
  </div>
</article>
HTML;
    }
    if ($cards === '') {
      $cards = '<div class="pdx-empty">No encontramos mochilas con ese filtro. <a href="/tienda">Ver todo el catálogo</a></div>';
    }

    $catHidden = $cat !== '' ? '<input type="hidden" name="categoria" value="' . StoreService::e($cat) . '">' : '';
    $body = <<<HTML
{$heroHtml}
<section class="pdx-container pdx-section">
  <div class="pdx-toolbar">
    <div class="pdx-chips">{$catButtons}</div>
    <form class="pdx-search" method="get" action="/tienda">
      {$catHidden}
      <input type="search" name="q" value="{$qE}" placeholder="Buscar modelo, SKU o color...">
      <select name="orden" onchange="this.form.submit()">
        <option value="destacado" {$sDest}>Destacados</option>
        <option value="precio_asc" {$sAsc}>Menor precio</option>
        <option value="precio_desc" {$sDesc}>Mayor precio</option>
        <option value="nuevo" {$sNew}>Novedades</option>
      </select>
      <button class="pdx-btn pdx-btn-dark" type="submit">Filtrar</button>
    </form>
  </div>
  <div class="pdx-grid">{$cards}</div>
</section>
HTML;
    return $this->renderPage('Catálogo de Mochilas', $body, (int) $cart['cantidad_total'], 'tienda');
  }

  public function producto(Request $request, $id): Response {
    $store = new StoreService();
    $cart = $store->getCart((string) $request->cookies->get('pdx_cart', ''));
    $p = $store->getProducto((int) $id, TRUE);
    if (!$p) {
      return new Response('Mochila no encontrada.', 404);
    }
    $imgs = $p['imagenes'];
    $slides = '';
    $thumbs = '';
    foreach ($imgs as $idx => $url) {
      $uE = StoreService::e($url);
      $act = $idx === 0 ? ' is-active' : '';
      $slides .= '<div class="pdx-g-slide' . $act . '" data-gslide="' . $idx . '"><img src="' . $uE . '" alt="Vista ' . ($idx + 1) . '"></div>';
      $thumbs .= '<button type="button" class="pdx-thumb' . $act . '" data-gthumb="' . $idx . '"><img src="' . $uE . '" alt="Miniatura ' . ($idx + 1) . '"></button>';
    }
    $nom = StoreService::e($p['nombre']);
    $sku = StoreService::e($p['sku']);
    $cat = StoreService::e($p['categoria']);
    $desc = nl2br(StoreService::e($p['descripcion']));
    $color = StoreService::e($p['color']);
    $mat = StoreService::e($p['material']);
    $lap = StoreService::e($p['tamano_laptop']);
    $cap = (int) $p['capacidad_litros'];
    $stock = (int) $p['stock_actual'];
    $precio = StoreService::money($p['precio']);
    $antHtml = ($p['precio_anterior'] !== NULL && (float) $p['precio_anterior'] > (float) $p['precio'])
      ? '<span class="pdx-old-price">' . StoreService::money($p['precio_anterior']) . '</span>' : '';
    $pid = (int) $p['id'];

    if ($stock > 0) {
      $buyHtml = <<<HTML
<div class="pdx-buy-box">
  <label for="pdx-qty">Cantidad</label>
  <div class="pdx-qty-row">
    <input id="pdx-qty" type="number" min="1" max="{$stock}" value="1">
    <button class="pdx-btn pdx-btn-primary js-add-cart" data-id="{$pid}" data-qty-input="#pdx-qty">Agregar al carrito</button>
  </div>
  <small class="pdx-stock-text">✅ {$stock} unidad(es) disponible(s) para despacho inmediato</small>
</div>
HTML;
    } else {
      $buyHtml = '<div class="pdx-buy-box"><button class="pdx-btn" disabled>Agotado temporalmente</button></div>';
    }

    $body = <<<HTML
<section class="pdx-container pdx-section">
  <a class="pdx-back" href="/tienda">← Volver al catálogo</a>
  <div class="pdx-detail">
    <div class="pdx-gallery">
      <div class="pdx-g-main">
        {$slides}
        <button class="pdx-car-nav prev js-gprev" type="button">‹</button>
        <button class="pdx-car-nav next js-gnext" type="button">›</button>
      </div>
      <div class="pdx-thumbs">{$thumbs}</div>
    </div>
    <div class="pdx-info">
      <span class="pdx-pill dark">{$cat} · {$sku}</span>
      <h1>{$nom}</h1>
      <div class="pdx-price-row big"><strong>{$precio}</strong>{$antHtml}</div>
      <p class="pdx-desc">{$desc}</p>
      {$buyHtml}
      <table class="pdx-specs-table">
        <tr><th>SKU</th><td>{$sku}</td></tr>
        <tr><th>Color</th><td>{$color}</td></tr>
        <tr><th>Capacidad</th><td>{$cap} litros</td></tr>
        <tr><th>Material</th><td>{$mat}</td></tr>
        <tr><th>Compartimento laptop</th><td>{$lap}</td></tr>
        <tr><th>Stock actual</th><td>{$stock} unid.</td></tr>
      </table>
    </div>
  </div>
</section>
HTML;
    return $this->renderPage($p['nombre'], $body, (int) $cart['cantidad_total'], 'tienda');
  }

  public function carrito(Request $request): Response {
    $store = new StoreService();
    $cart = $store->getCart((string) $request->cookies->get('pdx_cart', ''));
    $rows = '';
    foreach ($cart['items'] as $it) {
      $pid = (int) $it['producto_id'];
      $nom = StoreService::e($it['nombre']);
      $img = StoreService::e($it['imagen_principal']);
      $sku = StoreService::e($it['sku']);
      $pr = StoreService::money($it['precio']);
      $sub = StoreService::money($it['subtotal']);
      $qty = (int) $it['cantidad'];
      $st = (int) $it['stock_actual'];
      $warn = !$it['disponible'] ? '<div class="pdx-warn">Stock disponible actual: ' . $st . '. Ajusta la cantidad.</div>' : '';
      $rows .= <<<HTML
<tr>
  <td class="pdx-td-prod">
    <img src="{$img}" alt="{$nom}">
    <div><a href="/tienda/producto/{$pid}"><strong>{$nom}</strong></a><div class="pdx-meta">{$sku} · Stock: {$st}</div>{$warn}</div>
  </td>
  <td>{$pr}</td>
  <td>
    <div class="pdx-stepper">
      <button type="button" class="js-cart-qty" data-id="{$pid}" data-qty="{$qty}" data-delta="-1">−</button>
      <span>{$qty}</span>
      <button type="button" class="js-cart-qty" data-id="{$pid}" data-qty="{$qty}" data-delta="1">+</button>
    </div>
  </td>
  <td><strong>{$sub}</strong></td>
  <td><button type="button" class="pdx-link-del js-cart-remove" data-id="{$pid}">Quitar</button></td>
</tr>
HTML;
    }
    if ($rows === '') {
      $content = '<section class="pdx-container pdx-section"><div class="pdx-empty"><h2>Tu carrito está vacío</h2><p>Explora nuestros modelos y elige tu mochila.</p><a class="pdx-btn pdx-btn-primary" href="/tienda">Ir al catálogo</a></div></section>';
    } else {
      $subTotal = StoreService::money($cart['subtotal']);
      $falta = max(0, 250 - (float) $cart['subtotal']);
      $envioNota = $falta > 0 ? 'Te faltan <strong>' . StoreService::money($falta) . '</strong> para envío gratis.' : '🎉 ¡Ya calificas para <strong>envío gratis</strong>!';
      $content = <<<HTML
<section class="pdx-container pdx-section">
  <h1>Tu carrito de compras</h1>
  <div class="pdx-cart-layout">
    <div class="pdx-panel">
      <table class="pdx-table">
        <thead><tr><th>Mochila</th><th>Precio</th><th>Cantidad</th><th>Subtotal</th><th></th></tr></thead>
        <tbody>{$rows}</tbody>
      </table>
    </div>
    <aside class="pdx-panel pdx-summary">
      <h3>Resumen</h3>
      <div class="pdx-sum-row"><span>Subtotal</span><strong>{$subTotal}</strong></div>
      <p class="pdx-shipping-note">{$envioNota}</p>
      <a href="/tienda/checkout" class="pdx-btn pdx-btn-primary pdx-btn-block">Continuar con la compra →</a>
      <a href="/tienda" class="pdx-btn pdx-btn-ghost pdx-btn-block">Seguir viendo mochilas</a>
    </aside>
  </div>
</section>
HTML;
    }
    return $this->renderPage('Carrito', $content, (int) $cart['cantidad_total'], 'carrito');
  }

  public function checkout(Request $request): Response {
    $store = new StoreService();
    $cart = $store->getCart((string) $request->cookies->get('pdx_cart', ''));
    if (empty($cart['items'])) {
      $body = '<section class="pdx-container pdx-section"><div class="pdx-empty"><h2>No hay productos en tu carrito</h2><a class="pdx-btn pdx-btn-primary" href="/tienda">Ver mochilas</a></div></section>';
      return $this->renderPage('Checkout', $body, 0, 'carrito');
    }
    $list = '';
    foreach ($cart['items'] as $it) {
      $list .= '<div class="pdx-sum-item"><span>' . (int) $it['cantidad'] . '× ' . StoreService::e($it['nombre']) . '</span><strong>' . StoreService::money($it['subtotal']) . '</strong></div>';
    }
    $subtotalNum = (float) $cart['subtotal'];
    $subtotalTxt = StoreService::money($subtotalNum);
    $body = <<<HTML
<section class="pdx-container pdx-section">
  <h1>Finalizar compra</h1>
  <div id="pdx-checkout-error" class="pdx-alert-err" hidden></div>
  <form id="pdx-checkout-form" class="pdx-cart-layout" data-subtotal="{$subtotalNum}">
    <div class="pdx-panel pdx-form">
      <h3>1. Datos del cliente</h3>
      <div class="pdx-fgrid">
        <label>Nombre completo *<input required name="cliente_nombre" placeholder="Ej. Juan Pérez"></label>
        <label>DNI / RUC<input name="cliente_documento" placeholder="Ej. 71234567"></label>
        <label>Teléfono / WhatsApp *<input required name="cliente_telefono" placeholder="Ej. 951000000"></label>
        <label>Correo electrónico *<input required type="email" name="cliente_email" placeholder="cliente@correo.com"></label>
      </div>
      <h3>2. Entrega</h3>
      <div class="pdx-radios">
        <label><input type="radio" name="tipo_entrega" value="ENVIO" checked> Envío a domicilio / agencia</label>
        <label><input type="radio" name="tipo_entrega" value="RECOJO"> Recojo en tienda (S/ 0.00)</label>
      </div>
      <div id="pdx-envio-fields" class="pdx-fgrid">
        <label>Ciudad / Provincia *<input name="ciudad" value="Juliaca" placeholder="Juliaca, Puno, Lima, etc."></label>
        <label>Dirección exacta *<input name="direccion" placeholder="Av. / Jr. / N°"></label>
        <label class="pdx-span-2">Referencia<input name="referencia" placeholder="Cerca de..."></label>
      </div>
      <h3>3. Método de pago</h3>
      <div class="pdx-radios col"><label><input type="radio" name="metodo_pago" value="YAPE_PLIN" checked> Yape · Validación y autorización por administrador</label></div><div class="pdx-demo-notice"><strong>Pago con Yape en espera de autorización.</strong> Al confirmar tu pedido, verás el número y QR de Yape junto con el monto exacto. En cuanto el administrador apruebe tu pago, tu pantalla se actualizará automáticamente.</div>
      <label>Notas del pedido<textarea name="notas" rows="2" placeholder="Color opcional, horario de entrega, etc."></textarea></label>
      <button type="submit" id="pdx-submit-order" class="pdx-btn pdx-btn-primary pdx-btn-block">Confirmar pedido y reservar stock</button>
    </div>
    <aside class="pdx-panel pdx-summary">
      <h3>Resumen del pedido</h3>
      {$list}
      <hr>
      <div class="pdx-sum-row"><span>Subtotal</span><strong id="pdx-sum-sub">{$subtotalTxt}</strong></div>
      <div class="pdx-sum-row"><span>Envío estimado</span><strong id="pdx-sum-env">S/ 10.00</strong></div>
      <div class="pdx-sum-row total"><span>Total</span><strong id="pdx-sum-tot">{$subtotalTxt}</strong></div>
      <small>Envío gratis desde S/ 250.00. El servidor vuelve a calcular los precios y valida el stock.</small>
    </aside>
  </form>
</section>
HTML;
    return $this->renderPage('Finalizar compra', $body, (int) $cart['cantidad_total'], 'carrito');
  }

  public function pedido(Request $request, $codigo): Response {
    $store = new StoreService();
    $cart = $store->getCart((string) $request->cookies->get('pdx_cart', ''));
    $ped = $store->getPedido((string) $codigo);
    $tok = (string) $request->query->get('token', '');
    if (!$ped || $tok === '' || !hash_equals((string) $ped['token_consulta'], $tok)) {
      return new Response('Pedido no encontrado o enlace inválido.', 404);
    }
    $estados = StoreService::estados();
    $estInfo = $estados[$ped['estado']] ?? ['label' => $ped['estado'], 'color' => '#475569'];
    $metodos = StoreService::metodosPago();
    $metodoTxt = StoreService::e($metodos[$ped['metodo_pago']] ?? $ped['metodo_pago']);
    $stYape = \Drupal::state();
    $yapeNum = StoreService::e((string) $stYape->get('portadax_store.yape_numero', ''));
    $yapeTit = StoreService::e((string) $stYape->get('portadax_store.yape_titular', 'portaDAX'));
    $yapeQr = trim((string) $stYape->get('portadax_store.yape_qr_url', ''));
    $totalFmt = StoreService::e((string) ($ped['total'] ?? '0.00'));
    $estadoPed = (string) ($ped['estado'] ?? '');
    $refPed = StoreService::e((string) ($ped['referencia_pago'] ?? ''));

    if ($estadoPed === 'PENDIENTE_PAGO') {
      $datosYapeHtml = '';
      if ($yapeNum !== '') {
        $datosYapeHtml .= '<p style="margin:6px 0;font-size:16px;"><strong>Número Yape:</strong> ' . $yapeNum . '</p>';
      }
      if ($yapeTit !== '') {
        $datosYapeHtml .= '<p style="margin:4px 0;"><strong>Titular:</strong> ' . $yapeTit . '</p>';
      }
      $datosYapeHtml .= '<p style="margin:4px 0;font-size:16px;"><strong>Monto a yapear:</strong> S/ ' . $totalFmt . '</p>';
      $qrHtml = '';
      if ($yapeQr !== '') {
        $qrHtml = '<div style="margin:12px 0;"><img src="' . StoreService::e($yapeQr) . '" alt="QR Yape" style="max-width:220px;width:100%;height:auto;border-radius:10px;border:1px solid #d8b4fe;background:#fff;padding:6px;display:block;"></div>';
      }
      $paymentBox = '<div id="pdx-live-status" data-code="' . StoreService::e((string) ($ped['codigo'] ?? '')) . '" data-token="' . StoreService::e((string) $tok) . '" data-estado="PENDIENTE_PAGO" style="margin:16px 0;padding:18px;border:1px solid #d8b4fe;background:#faf5ff;color:#3b0764;border-radius:12px;">'
        . '<div style="font-size:17px;font-weight:700;margin-bottom:6px;">Realiza tu pago con Yape</div>'
        . '<p style="margin:0 0 10px;color:#475569;">Escanea el QR o yapea al número indicado. Esta pantalla se actualizará automáticamente en cuanto el administrador apruebe tu compra.</p>'
        . $datosYapeHtml
        . $qrHtml
        . '<div style="margin-top:12px;display:flex;flex-wrap:wrap;gap:10px;align-items:center;">'
        . '<button type="button" id="pdx-live-check" class="pdx-btn pdx-btn-primary">Verificar estado ahora</button>'
        . '<span id="pdx-live-msg" style="font-size:13px;color:#64748b;">Esperando aprobación automática...</span>'
        . '</div></div><script src="/modules/custom/portadax_store/js/pdx_live_status.js?v=2"></script>';
    } elseif (in_array($estadoPed, ['PAGADO', 'EN_PREPARACION', 'ENVIADO', 'ENTREGADO'], TRUE)) {
      $refExtra = $refPed !== '' ? '<p style="margin:6px 0 0;font-size:14px;"><strong>N.° de operación:</strong> ' . $refPed . '</p>' : '';
      $paymentBox = '<div id="pdx-live-status" data-estado="' . StoreService::e($estadoPed) . '" style="margin:16px 0;padding:18px;border:1px solid #86efac;background:#f0fdf4;color:#166534;border-radius:12px;">'
        . '<div style="font-size:18px;font-weight:700;margin-bottom:4px;">¡Compra exitosa! Tu pago ha sido confirmado</div>'
        . '<p style="margin:0;">Gracias por tu compra en portaDAX. Tu pedido fue validado y aprobado.</p>'
        . $refExtra
        . '</div>';
    } elseif ($estadoPed === 'CANCELADO') {
      $paymentBox = '<div id="pdx-live-status" data-estado="CANCELADO" style="margin:16px 0;padding:18px;border:1px solid #fecaca;background:#fef2f2;color:#991b1b;border-radius:12px;">'
        . '<div style="font-size:18px;font-weight:700;margin-bottom:4px;">Pedido cancelado</div>'
        . '<p style="margin:0;">Este pedido fue cancelado o rechazado por el administrador.</p>'
        . '</div>';
    }
elseif ($ped['estado'] === 'PAGO_SIMULADO') {
      $reference = StoreService::e($ped['referencia_pago']);
      $paymentBox = '<div class="pdx-demo-status success"><strong>Pago de demostración aprobado.</strong><p>No se realizó ningún cargo ni transferencia. Esta referencia es ficticia: ' . $reference . '</p></div>';
    }
    else {
      $paymentBox = '<div class="pdx-pay-box"><strong>¿Necesitas ayuda con tu pedido?</strong><p>Escríbenos y te ayudaremos a coordinar los siguientes pasos.</p><a class="pdx-btn pdx-btn-primary" href="https://wa.me/51900702959" target="_blank" rel="noopener noreferrer">Consultar por WhatsApp</a></div>';
    }
    $rows = '';
    foreach ($ped['items'] as $it) {
      $rows .= '<tr><td>' . StoreService::e($it['sku']) . '</td><td>' . StoreService::e($it['nombre_producto']) . '</td><td>' . (int) $it['cantidad'] . '</td><td>' . StoreService::money($it['precio_unitario']) . '</td><td><strong>' . StoreService::money($it['subtotal']) . '</strong></td></tr>';
    }
    $codE = StoreService::e($ped['codigo']);
    $cliE = StoreService::e($ped['cliente_nombre']);
    $telE = StoreService::e($ped['cliente_telefono']);
    $dirE = $ped['tipo_entrega'] === 'RECOJO' ? 'Recojo en tienda' : StoreService::e($ped['ciudad'] . ' · ' . $ped['direccion']);
    $sub = StoreService::money($ped['subtotal']);
    $env = StoreService::money($ped['costo_envio']);
    $tot = StoreService::money($ped['total']);
    if (isset($ped) && is_array($ped) && ($ped['estado'] ?? '') === 'PENDIENTE_PAGO') { \Drupal\portadax_store\Service\MailNotifier::enviar($ped, 'PEDIDO_CREADO'); }
    $estLbl = StoreService::e($estInfo['label']);
    $estCol = StoreService::e($estInfo['color']);
    if ($isDemoPayment && $ped['estado'] === 'PENDIENTE_PAGO') {
      $orderBadge = 'Pedido creado · Stock aún no descontado';
      $orderThanks = 'Guardamos tu pedido de demostración. El inventario se actualizará solo cuando pulses el botón de simulación.';
    }
    elseif ($ped['estado'] === 'PAGO_SIMULADO') {
      $orderBadge = 'Pago simulado · Inventario actualizado';
      $orderThanks = 'El sistema registró una aprobación de prueba y actualizó el inventario; no hubo un cobro ni movimiento de dinero real.';
    }
    else {
      $orderBadge = 'Pedido registrado · Stock reservado';
      $orderThanks = 'Guardamos tu pedido y reservamos las unidades correspondientes.';
    }
    $orderBadge = StoreService::e($orderBadge);
    $orderThanks = StoreService::e($orderThanks);

    $body = <<<HTML
<section class="pdx-container pdx-section">
  <div class="pdx-panel pdx-receipt">
    <div class="pdx-rec-head">
      <div>
        <span class="pdx-pill dark">{$orderBadge}</span>
        <h1>{$codE}</h1>
      </div>
      <span class="pdx-status-pill" style="background:{$estCol}">{$estLbl}</span>
    </div>
    <p>Gracias, <strong>{$cliE}</strong>. {$orderThanks}</p>
    <div class="pdx-info-grid">
      <div><strong>Cliente:</strong> {$cliE}<br><strong>Teléfono:</strong> {$telE}</div>
      <div><strong>Entrega:</strong> {$dirE}<br><strong>Pago elegido:</strong> {$metodoTxt}</div>
    </div>
    <table class="pdx-table">
      <thead><tr><th>SKU</th><th>Producto</th><th>Cant.</th><th>Unitario</th><th>Subtotal</th></tr></thead>
      <tbody>{$rows}</tbody>
    </table>
    <div class="pdx-rec-tot">
      <div>Subtotal: <strong>{$sub}</strong></div>
      <div>Envío: <strong>{$env}</strong></div>
      <div class="big">Total: <strong>{$tot}</strong></div>
    </div>
    {$paymentBox}
    <div class="pdx-slide-actions" style="margin-top:18px">
      <button type="button" class="pdx-btn pdx-btn-dark" onclick="window.print()">Imprimir comprobante</button>
      <a href="/tienda" class="pdx-btn pdx-btn-ghost">Volver a la tienda</a>
    </div>
  </div>
</section>
HTML;
    return $this->renderPage('Pedido ' . $ped['codigo'], $body, (int) $cart['cantidad_total'], '');
  }


  public function estadoPedidoVivo(\Symfony\Component\HttpFoundation\Request $request, $codigo): \Symfony\Component\HttpFoundation\JsonResponse {
    $codigo = trim((string) $codigo);
    $tok = trim((string) $request->query->get('token', ''));
    $headers = [
      'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
      'Pragma' => 'no-cache',
    ];
    if ($codigo === '' || $tok === '') {
      return new \Symfony\Component\HttpFoundation\JsonResponse(['ok' => FALSE, 'error' => 'Faltan parámetros.'], 400, $headers);
    }
    $store = new StoreService();
    $ped = $store->getPedido($codigo);
    if (!$ped) {
      return new \Symfony\Component\HttpFoundation\JsonResponse(['ok' => FALSE, 'error' => 'Pedido no encontrado.'], 404, $headers);
    }
    if (!hash_equals((string) ($ped['token_consulta'] ?? ''), $tok)) {
      return new \Symfony\Component\HttpFoundation\JsonResponse(['ok' => FALSE, 'error' => 'Token inválido.'], 403, $headers);
    }
    $estado = (string) ($ped['estado'] ?? '');
    $estados = StoreService::estados();
    $label = (string) ($estados[$estado]['label'] ?? $estado);
    return new \Symfony\Component\HttpFoundation\JsonResponse([
      'ok' => TRUE,
      'codigo' => (string) ($ped['codigo'] ?? $codigo),
      'estado' => $estado,
      'estado_label' => $label,
      'referencia_pago' => (string) ($ped['referencia_pago'] ?? ''),
    ], 200, $headers);
  }
}
