(function(){
  function toast(msg, isErr){
    var el = document.getElementById('pdx-toast');
    if(!el) return;
    el.textContent = msg;
    el.style.background = isErr ? '#b91c1c' : '#0f172a';
    el.hidden = false;
    clearTimeout(window.__pdxToastTimer);
    window.__pdxToastTimer = setTimeout(function(){ el.hidden = true; }, 3200);
  }
  function setCount(n){
    var b = document.getElementById('pdx-cart-count');
    if(b) b.textContent = String(n);
  }
  var menuToggle = document.querySelector('.pdx-mobile-toggle');
  var mainNav = document.getElementById('pdx-main-nav');
  if(menuToggle && mainNav){
    menuToggle.addEventListener('click',function(){
      var open=mainNav.classList.toggle('is-open');
      menuToggle.setAttribute('aria-expanded',open?'true':'false');
      menuToggle.setAttribute('aria-label',open?'Cerrar menú':'Abrir menú');
      menuToggle.textContent=open?'×':'☰';
    });
  }
  function cartReq(payload){
    return fetch('/tienda/api/carrito', {
      method: 'POST',
      headers: {'Content-Type':'application/json'},
      body: JSON.stringify(payload)
    }).then(function(r){ return r.json().then(function(d){ return {status:r.status, data:d}; }); });
  }

  // Hero carousel
  var car = document.querySelector('.pdx-carousel');
  if(car){
    var slides = car.querySelectorAll('.pdx-slide');
    var dots = car.querySelectorAll('.pdx-dot');
    var idx = 0, timer;
    function show(n){
      if(!slides.length) return;
      idx = (n + slides.length) % slides.length;
      slides.forEach(function(s,i){ s.classList.toggle('is-active', i===idx); });
      dots.forEach(function(d,i){ d.classList.toggle('is-active', i===idx); });
    }
    var prev = car.querySelector('.prev'), next = car.querySelector('.next');
    if(prev) prev.addEventListener('click', function(){ show(idx-1); });
    if(next) next.addEventListener('click', function(){ show(idx+1); });
    dots.forEach(function(d){ d.addEventListener('click', function(){ show(parseInt(d.dataset.dot,10)); }); });
    function startAuto(){ if(slides.length>1) timer = setInterval(function(){ show(idx+1); }, 5000); }
    car.addEventListener('mouseenter', function(){ clearInterval(timer); });
    car.addEventListener('mouseleave', startAuto);
    startAuto();
  }

  // Product detail gallery carousel
  var gSlides = document.querySelectorAll('.pdx-g-slide');
  var gThumbs = document.querySelectorAll('.pdx-thumb');
  if(gSlides.length){
    var gi = 0;
    function gShow(n){
      gi = (n + gSlides.length) % gSlides.length;
      gSlides.forEach(function(s,i){ s.classList.toggle('is-active', i===gi); });
      gThumbs.forEach(function(t,i){ t.classList.toggle('is-active', i===gi); });
    }
    var gp = document.querySelector('.js-gprev'), gn = document.querySelector('.js-gnext');
    if(gp) gp.addEventListener('click', function(){ gShow(gi-1); });
    if(gn) gn.addEventListener('click', function(){ gShow(gi+1); });
    gThumbs.forEach(function(t){ t.addEventListener('click', function(){ gShow(parseInt(t.dataset.gthumb,10)); }); });
  }

  // Add to cart
  document.querySelectorAll('.js-add-cart').forEach(function(btn){
    btn.addEventListener('click', function(){
      var id = parseInt(btn.dataset.id, 10);
      var qty = 1;
      if(btn.dataset.qtyInput){
        var inp = document.querySelector(btn.dataset.qtyInput);
        if(inp) qty = Math.max(1, parseInt(inp.value, 10) || 1);
      }
      btn.disabled = true;
      cartReq({action:'add', producto_id:id, cantidad:qty}).then(function(res){
        btn.disabled = false;
        if(res.data && res.data.ok){
          setCount(res.data.carrito.cantidad_total);
          toast('Mochila agregada al carrito (' + res.data.carrito.cantidad_total + ').');
        } else {
          toast((res.data && res.data.error) || 'No se pudo agregar.', true);
        }
      }).catch(function(){ btn.disabled = false; toast('Error de conexión.', true); });
    });
  });

  // Cart qty & remove
  document.querySelectorAll('.js-cart-qty').forEach(function(btn){
    btn.addEventListener('click', function(){
      var id = parseInt(btn.dataset.id,10);
      var nextQty = parseInt(btn.dataset.qty,10) + parseInt(btn.dataset.delta,10);
      cartReq({action:'update', producto_id:id, cantidad:Math.max(0,nextQty)}).then(function(res){
        if(res.data && res.data.ok) location.reload();
        else toast((res.data && res.data.error) || 'Stock insuficiente.', true);
      });
    });
  });
  document.querySelectorAll('.js-cart-remove').forEach(function(btn){
    btn.addEventListener('click', function(){
      cartReq({action:'remove', producto_id:parseInt(btn.dataset.id,10)}).then(function(){ location.reload(); });
    });
  });

  // Explicit, no-charge payment demonstration. It never collects bank/card data.
  document.querySelectorAll('.js-simulate-payment').forEach(function(btn){
    btn.addEventListener('click',function(){
      var error=btn.parentNode.querySelector('.pdx-demo-error');
      if(error){ error.hidden=true; error.textContent=''; }
      btn.disabled=true; btn.textContent='Registrando resultado de prueba...';
      fetch('/tienda/api/checkout',{
        method:'POST',
        headers:{'Content-Type':'application/json'},
        body:JSON.stringify({action:'simular_pago',codigo:btn.dataset.code,token:btn.dataset.token})
      }).then(function(r){return r.json();}).then(function(res){
        if(res&&res.ok&&res.redirect){ window.location.href=res.redirect; return; }
        if(error){ error.textContent=(res&&res.error)||'No se pudo completar la demostración.'; error.hidden=false; }
        btn.disabled=false; btn.textContent='Simular pago aprobado';
      }).catch(function(){
        if(error){ error.textContent='No pudimos conectar con la tienda. Intenta otra vez.'; error.hidden=false; }
        btn.disabled=false; btn.textContent='Simular pago aprobado';
      });
    });
  });

  // Checkout calculation + submit
  var form = document.getElementById('pdx-checkout-form');
  if(form){
    var sub = parseFloat(form.dataset.subtotal || '0');
    var envioFields = document.getElementById('pdx-envio-fields');
    var envEl = document.getElementById('pdx-sum-env');
    var totEl = document.getElementById('pdx-sum-tot');
    var errEl = document.getElementById('pdx-checkout-error');
    function calc(){
      var tipo = (form.querySelector('input[name="tipo_entrega"]:checked') || {}).value || 'ENVIO';
      if(envioFields) envioFields.style.display = tipo === 'RECOJO' ? 'none' : 'grid';
      var ciudad = ((form.querySelector('input[name="ciudad"]') || {}).value || '').toLowerCase();
      var env = 0;
      if(tipo !== 'RECOJO' && sub < 250){
        if(ciudad.includes('juliaca') || ciudad.includes('puno') || ciudad.includes('san rom')) env = 10;
        else if(ciudad.includes('lima')) env = 15;
        else env = 18;
      }
      if(envEl) envEl.textContent = 'S/ ' + env.toFixed(2);
      if(totEl) totEl.textContent = 'S/ ' + (sub + env).toFixed(2);
    }
    form.querySelectorAll('input[name="tipo_entrega"], input[name="ciudad"]').forEach(function(el){
      el.addEventListener('change', calc); el.addEventListener('input', calc);
    });
    calc();
    form.addEventListener('submit', function(ev){
      ev.preventDefault();
      errEl.hidden = true;
      var btn = document.getElementById('pdx-submit-order');
      btn.disabled = true; btn.textContent = 'Procesando pedido...';
      var fd = new FormData(form);
      var payload = {};
      fd.forEach(function(v,k){ payload[k] = v; });
      fetch('/tienda/api/checkout', {
        method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify(payload)
      }).then(function(r){ return r.json(); }).then(function(res){
        if(res && res.ok && res.pedido && res.pedido.redirect){
          window.location.href = res.pedido.redirect;
        } else {
          errEl.textContent = (res && res.error) || 'No se pudo procesar el pedido.';
          errEl.hidden = false;
          btn.disabled = false; btn.textContent = 'Confirmar pedido y reservar stock';
        }
      }).catch(function(){
        errEl.textContent = 'Error de red al confirmar el pedido.';
        errEl.hidden = false;
        btn.disabled = false; btn.textContent = 'Confirmar pedido y reservar stock';
      });
    });
  }
})();

/* PDX_CHAT_START */
(function(){
  var WEBHOOK='https://aldo.app.n8n.cloud/webhook/portadax-chat', voiceOn=false, rec=null, listening=false;
  function el(t,c,x){ var n=document.createElement(t); if(c) n.className=c; if(x!==undefined) n.textContent=x; return n; }
  function safePath(s){ return typeof s==='string' && s.indexOf('/')===0 && s.indexOf('//')!==0; }
  function speak(text){
    if(!voiceOn || !('speechSynthesis' in window)) return;
    try{
      window.speechSynthesis.cancel();
      var clean=String(text||'').replace(/https?:\/\/\S+/g,'').replace(/[•\n]+/g,'. ');
      var u=new SpeechSynthesisUtterance(clean); u.lang='es-PE';
      var vs=window.speechSynthesis.getVoices()||[];
      var v=vs.find(function(x){return /^es-PE/i.test(x.lang);})||vs.find(function(x){return /^es/i.test(x.lang);});
      if(v) u.voice=v;
      window.speechSynthesis.speak(u);
    }catch(_){}
  }
  function init(){
    if(document.getElementById('pdx-chat-fab')) return;
    var fab=el('button','pdx-chat-fab','💬 Asistente'); fab.id='pdx-chat-fab'; fab.type='button';
    var box=el('div','pdx-chat-box'); box.id='pdx-chat-box';
    var head=el('div','pdx-chat-head'), tw=el('div'), hb=el('div','pdx-chat-hbtns');
    tw.appendChild(el('strong','','Asistente portaDAX')); tw.appendChild(el('small','','Stock y precios en vivo'));
    var vbtn=el('button','pdx-chat-icon','🔇'); vbtn.type='button'; vbtn.title='Activar/silenciar voz';
    var cbtn=el('button','pdx-chat-icon','✕'); cbtn.type='button'; cbtn.title='Cerrar';
    hb.appendChild(vbtn); hb.appendChild(cbtn); head.appendChild(tw); head.appendChild(hb);
    var msgs=el('div','pdx-chat-msgs'), chips=el('div','pdx-chat-chips'), form=el('form','pdx-chat-form');
    var input=el('input'); input.type='text'; input.placeholder='Escribe o dicta qué buscas...';
    var mic=el('button','pdx-chat-mic','🎤'); mic.type='button'; mic.title='Dictar por voz';
    var send=el('button','pdx-chat-send','Enviar'); send.type='submit';
    form.appendChild(input); form.appendChild(mic); form.appendChild(send);
    box.appendChild(head); box.appendChild(msgs); box.appendChild(chips); box.appendChild(form);
    document.body.appendChild(fab); document.body.appendChild(box);
    function addMsg(role,text,prods){
      var m=el('div','pdx-chat-msg '+role,text);
      if(role==='bot' && Array.isArray(prods) && prods.length){
        var list=el('div','pdx-chat-prods');
        prods.slice(0,3).forEach(function(p){
          var a=el('a','pdx-chat-prod'); a.href=safePath(p.url)?p.url:'/tienda';
          if(safePath(p.imagen_principal)){
            var im=document.createElement('img'); im.src=p.imagen_principal; im.alt=String(p.nombre||''); a.appendChild(im);
          }
          var inf=el('div');
          inf.appendChild(el('b','',String(p.nombre||'Mochila')));
          inf.appendChild(el('span','','S/ '+Number(p.precio||0).toFixed(2)+' · Stock: '+(p.stock_actual||0)));
          a.appendChild(inf); list.appendChild(a);
        });
        m.appendChild(list);
      }
      msgs.appendChild(m); msgs.scrollTop=msgs.scrollHeight; return m;
    }
    addMsg('bot','Hola, soy el asistente de portaDAX. Dime qué categoría, tamaño de laptop o presupuesto buscas.');
    ['Ejecutiva 15.6"','Urbana hasta 180','Viaje','Escolar'].forEach(function(lbl){
      var ch=el('button','pdx-chat-chip',lbl); ch.type='button';
      ch.addEventListener('click',function(){ ask(lbl); }); chips.appendChild(ch);
    });
    function ask(text){
      var q=String(text||'').trim(); if(!q) return;
      input.value=''; addMsg('user',q); var wait=addMsg('bot','Consultando stock en vivo...');
      fetch(WEBHOOK,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({message:q})})
        .then(function(r){return r.json();})
        .then(function(d){
          wait.remove();
          if(d&&d.ok&&d.reply){ addMsg('bot',String(d.reply),d.productos); speak(d.reply); }
          else addMsg('bot','No obtuve respuesta del catálogo. Intenta otra consulta.');
        })
        .catch(function(){ wait.remove(); addMsg('bot','No pude conectar con el asistente.'); });
    }
    fab.addEventListener('click',function(){ box.classList.toggle('open'); if(box.classList.contains('open')) input.focus(); });
    cbtn.addEventListener('click',function(){ box.classList.remove('open'); });
    vbtn.addEventListener('click',function(){
      voiceOn=!voiceOn; vbtn.textContent=voiceOn?'🔊':'🔇';
      if(!voiceOn && 'speechSynthesis' in window) window.speechSynthesis.cancel();
    });
    form.addEventListener('submit',function(e){ e.preventDefault(); ask(input.value); });
    mic.addEventListener('click',function(){
      var SR=window.SpeechRecognition||window.webkitSpeechRecognition;
      if(!SR){ addMsg('bot','Este navegador no admite dictado por voz. Prueba Chrome/Edge o escribe tu consulta.'); return; }
      if(listening&&rec){ rec.stop(); return; }
      rec=new SR(); rec.lang='es-PE'; rec.interimResults=false; rec.maxAlternatives=1;
      rec.onstart=function(){ listening=true; mic.classList.add('listening'); };
      rec.onend=function(){ listening=false; mic.classList.remove('listening'); };
      rec.onerror=function(ev){ listening=false; mic.classList.remove('listening'); if(ev&&ev.error==='not-allowed') addMsg('bot','Permite el acceso al micrófono.'); };
      rec.onresult=function(ev){ var t=ev.results&&ev.results[0]&&ev.results[0][0]?ev.results[0][0].transcript:''; if(t) ask(t); };
      rec.start();
    });
  }
  if(document.readyState==='loading') document.addEventListener('DOMContentLoaded',init); else init();
})();
/* PDX_CHAT_END */
