(function () {
  var box = document.getElementById('pdx-live-status');
  if (!box) return;

  var codigo = box.getAttribute('data-code') || '';
  var token = box.getAttribute('data-token') || '';
  var estadoInicial = box.getAttribute('data-estado') || '';
  if (!codigo || !token || estadoInicial !== 'PENDIENTE_PAGO') return;

  var msgEl = document.getElementById('pdx-live-msg');
  var btnCheck = document.getElementById('pdx-live-check');
  var finalizado = false;
  var url = '/tienda/pedido/' + encodeURIComponent(codigo) + '/estado?token=' + encodeURIComponent(token);

  function esc(s) {
    return String(s || '').replace(/[&<>"']/g, function (c) {
      return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];
    });
  }

  function mostrarExito(ref) {
    finalizado = true;
    box.style.background = '#f0fdf4';
    box.style.borderColor = '#86efac';
    box.style.color = '#166534';
    var extra = ref ? '<p style="margin:6px 0 0;font-size:14px;"><strong>N.° de operación:</strong> ' + esc(ref) + '</p>' : '';
    box.innerHTML = '<div style="font-size:18px;font-weight:700;margin-bottom:6px;">¡Compra exitosa! Tu pago fue confirmado</div>'
      + '<p style="margin:0;">El administrador validó tu pago con Yape. Ya enviamos la confirmación a tu correo electrónico.</p>'
      + extra
      + '<p style="margin:10px 0 0;font-size:13px;opacity:.85;">Actualizando tu comprobante...</p>';
    setTimeout(function () { window.location.reload(); }, 2200);
  }

  function mostrarCancelado() {
    finalizado = true;
    box.style.background = '#fef2f2';
    box.style.borderColor = '#fecaca';
    box.style.color = '#991b1b';
    box.innerHTML = '<div style="font-size:18px;font-weight:700;margin-bottom:6px;">Pedido cancelado</div>'
      + '<p style="margin:0;">Tu pedido fue rechazado o cancelado por el administrador.</p>'
      + '<p style="margin:10px 0 0;font-size:13px;opacity:.85;">Actualizando tu comprobante...</p>';
    setTimeout(function () { window.location.reload(); }, 2200);
  }

  function consultar() {
    if (finalizado) return;
    fetch(url + '&_t=' + Date.now(), { cache: 'no-store', credentials: 'same-origin' })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (d) {
        if (!d || !d.ok) return;
        if (d.estado === 'PAGADO' || d.estado === 'EN_PREPARACION' || d.estado === 'ENVIADO' || d.estado === 'ENTREGADO') {
          mostrarExito(d.referencia_pago || '');
        } else if (d.estado === 'CANCELADO') {
          mostrarCancelado();
        } else if (msgEl) {
          msgEl.textContent = 'Última verificación: ' + new Date().toLocaleTimeString();
        }
      })
      .catch(function () {});
  }

  if (btnCheck) {
    btnCheck.addEventListener('click', function () {
      if (msgEl) msgEl.textContent = 'Verificando...';
      consultar();
    });
  }

  setTimeout(consultar, 1200);

  var timer = setInterval(function () {
    if (finalizado) {
      clearInterval(timer);
      return;
    }
    consultar();
  }, 4000);
})();
