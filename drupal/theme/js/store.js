(function (Drupal, once) {
  'use strict';
  Drupal.behaviors.alezakStore = {
    attach(context) {
      once('alezak-catalog-v2', '#product-grid', context).forEach(function(grid) {
        const search = document.getElementById('product-search');
        const brand = document.getElementById('brand-filter');
        const sort = document.getElementById('sort-products');
        const budget = document.getElementById('budget-filter');
        const memory = document.getElementById('memory-filter');
        const favoritesToggle = document.getElementById('favorites-toggle');
        const favoriteCount = document.getElementById('favorite-count');
        const compareBar = document.getElementById('compare-bar');
        const compareCount = document.getElementById('compare-count');
        const compareDialog = document.getElementById('compare-dialog');
        const openCompare = document.getElementById('open-compare');
        const compareBody = document.getElementById('compare-body');
        const cards = Array.from(grid.querySelectorAll('.product-card'));
        const brands = Array.from(document.querySelectorAll('[data-brand-choice]'));
        let favorites = new Set();
        try { const saved=JSON.parse(localStorage.getItem('alezak-favorites-v2') || '[]'); if(Array.isArray(saved)) favorites=new Set(saved.filter(x=>typeof x==='string')); } catch(e) {}
        let favoriteOnly=false;
        const initialParams=new URLSearchParams(window.location.search);
        if(initialParams.get('q'))search.value=initialParams.get('q').slice(0,100);
        if(initialParams.get('brand') && [...brand.options].some(option=>option.value===initialParams.get('brand')))brand.value=initialParams.get('brand');
        const compare=new Set();
        const normalize = s => String(s).toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
        function storeFavorites() { try { localStorage.setItem('alezak-favorites-v2',JSON.stringify([...favorites])); } catch(e) {} }
        function refresh() {
          const query = normalize(search.value.trim());
          const sorted = [...cards].sort((a,b) => sort.value === 'low' ? Number(a.dataset.price)-Number(b.dataset.price) : sort.value === 'high' ? Number(b.dataset.price)-Number(a.dataset.price) : Number(a.dataset.index)-Number(b.dataset.index));
          let shown = 0;
          sorted.forEach(card => {
            const favored=favorites.has(card.dataset.key);
            card.hidden = !normalize(card.dataset.search).includes(query) ||
              (brand.value !== '' && card.dataset.brand !== brand.value) ||
              (budget.value!=='' && Number(card.dataset.price)>Number(budget.value)) ||
              (memory && memory.value !== '' && !card.dataset.specs.includes(memory.value+' GB')) ||
              (favoriteOnly && !favored);
            if (!card.hidden) shown++;
            const favorite=card.querySelector('.az-favorite');
            favorite.textContent=favored?'♥':'♡';
            favorite.setAttribute('aria-pressed',String(favored));
            favorite.setAttribute('aria-label',(favored?'Quitar ':'Guardar ')+card.dataset.name+(favored?' de favoritos':' en favoritos'));
            const check=card.querySelector('.az-compare-check');
            check.checked=compare.has(card.dataset.key);
            check.disabled=compare.size>=3&&!check.checked;
            grid.appendChild(card);
          });
          brands.forEach(btn=>{const active=btn.dataset.brandChoice===brand.value;btn.classList.toggle('active',active);btn.setAttribute('aria-pressed',String(active));});
          favoritesToggle.setAttribute('aria-pressed',String(favoriteOnly));
          favoriteCount.textContent=String(cards.filter(c=>favorites.has(c.dataset.key)).length);
          document.getElementById('product-count').textContent = shown + (shown===1?' producto':' productos');
          document.getElementById('no-results').hidden = shown > 0;
          compareBar.hidden=compare.size===0;
          compareCount.textContent=compare.size+' de 3 equipos';
          openCompare.disabled=compare.size<2;
        }
        function reset(){search.value='';brand.value='';budget.value='';sort.value='default';if(memory)memory.value='';favoriteOnly=false;refresh();}
        cards.forEach(card=>{
          card.querySelector('.az-favorite').addEventListener('click',()=>{
            const key=card.dataset.key;
            if(favorites.has(key))favorites.delete(key);else favorites.add(key);
            storeFavorites();refresh();
          });
          card.querySelector('.az-compare-check').addEventListener('change',ev=>{
            const key=card.dataset.key;
            if(ev.target.checked&&compare.size<3)compare.add(key);else compare.delete(key);
            refresh();
          });
        });
        brands.forEach(btn=>btn.addEventListener('click',()=>{brand.value=btn.dataset.brandChoice;refresh();}));
        search.addEventListener('input', refresh); brand.addEventListener('change', refresh); sort.addEventListener('change', refresh); budget.addEventListener('change',refresh);if(memory)memory.addEventListener('change',refresh);
        favoritesToggle.addEventListener('click',()=>{favoriteOnly=!favoriteOnly;refresh();});
        document.getElementById('reset-filters').addEventListener('click',reset);
        document.getElementById('reset-empty').addEventListener('click',reset);
        document.getElementById('clear-compare').addEventListener('click',()=>{compare.clear();refresh();});
        openCompare.addEventListener('click',()=>{
          const selected=cards.filter(c=>compare.has(c.dataset.key));
          if(selected.length<2)return;
          const table=document.createElement('table');
          function addRow(label,values,head=false){
            const tr=document.createElement('tr');
            const th=document.createElement('th');th.scope='row';th.textContent=label;tr.appendChild(th);
            values.forEach(v=>{const cell=document.createElement(head?'th':'td');if(head)cell.scope='col';if(v instanceof Node)cell.appendChild(v);else cell.textContent=v;tr.appendChild(cell);});table.appendChild(tr);
          }
          addRow('Modelo',selected.map(c=>c.dataset.name),true);
          addRow('Marca',selected.map(c=>c.dataset.brand));
          addRow('Características',selected.map(c=>c.dataset.specs||'No especificado'));
          addRow('Precio',selected.map(c=>c.dataset.formattedPrice));
          addRow('Detalles',selected.map(c=>{const link=document.createElement('a');link.href=c.dataset.url;link.textContent='Ver equipo';return link;}));
          compareBody.replaceChildren(table);compareDialog.showModal();
        });
        document.getElementById('close-compare').addEventListener('click',()=>compareDialog.close());
        refresh();
      });
      // A single purchase form, with a real POST to the Drupal form route.
      once('alezak-buy-v6', '#az-buy-v6', context).forEach(dialog => {
        const form = dialog.querySelector('form.az-guest-buy-v6');
        if (!form || typeof dialog.showModal !== 'function') return;
        let previous = null;
        document.querySelectorAll('.az-open-buy').forEach(link => link.addEventListener('click', event => {
          event.preventDefault();
          previous = link;
          form.querySelector('[name="product_id"]').value = link.dataset.azProduct;
          dialog.querySelector('#az-buy-name').textContent = link.dataset.azName;
          dialog.querySelector('#az-buy-price').textContent = link.dataset.azPrice;
          const submit = form.querySelector('[type=submit]');
          if (submit) submit.disabled = false;
          dialog.showModal();
        }));
        dialog.querySelector('#az-buy-close').addEventListener('click', () => dialog.close());
        dialog.addEventListener('close', () => { if(previous) previous.focus(); });
      });
      once('alezak-form-v6', 'form.az-guest-buy-v6', context).forEach(form => {
        const field = name => form.elements.namedItem(name);
        const errors = form.querySelector('.az-inline-error');
        const showError = message => { if(errors) { errors.textContent=message; errors.hidden=false; } };
        const clearError = () => { if(errors) { errors.textContent=''; errors.hidden=true; } };
        form.querySelector('.az-fill-demo')?.addEventListener('click', () => {
          const samples = {first_name:'Ana',last_name:'Pérez',email:'cliente@example.com',dni:'00000000'};
          Object.keys(samples).forEach(key=>{if(field(key))field(key).value=samples[key];});
          clearError();
        });
        form.addEventListener('invalid', event => {
          showError('Revisa los campos obligatorios y marca la aceptación antes de continuar.');
          if (event.target && event.target.scrollIntoView) event.target.scrollIntoView({block:'nearest'});
        }, true);
        form.addEventListener('submit', event => {
          clearError();
          if (!field('product_id')?.value || !Number(field('product_id').value)) {
            event.preventDefault(); showError('Selecciona un producto desde el catálogo.'); return;
          }
          if (!/^[a-z0-9._+\-]+@example\.(com|org|net|invalid)$/i.test(field('email')?.value.trim()||'')) {
            event.preventDefault(); showError('Usa un correo ficticio como cliente@example.com.'); field('email')?.focus(); return;
          }
          if (field('dni')?.value !== '00000000') {
            event.preventDefault(); showError('Escribe el DNI de prueba 00000000.'); field('dni')?.focus(); return;
          }
          // Do not disable the submit control here: Drupal requires the
          // clicked submit button value to identify the actual action.
          if (form.dataset.submitting==='1') {event.preventDefault();return;}
          form.dataset.submitting='1';
          const submit=form.querySelector('[type=submit]');
          if(submit)submit.setAttribute('aria-busy','true');
        });
        window.addEventListener('pageshow',()=>{delete form.dataset.submitting;form.querySelector('[type=submit]')?.removeAttribute('aria-busy');});
      });
      once('alezak-chat', '#chat-launcher', context).forEach(function(launcher) {
        const panel = document.getElementById('chat-panel');
        const form = document.getElementById('chat-form'); const input = document.getElementById('chat-input');
        const messages = document.getElementById('chat-messages');
        const sendButton = form.querySelector('button[type=submit]');
        let busy = false;
        function open(value) { panel.hidden = !value; launcher.setAttribute('aria-expanded', String(value)); if (value) input.focus(); }
        function msg(text, css) { const p = document.createElement('p'); p.className=css; p.textContent=text; messages.appendChild(p); messages.scrollTop=messages.scrollHeight; return p; }
        launcher.addEventListener('click',()=>open(panel.hidden)); document.getElementById('chat-close').addEventListener('click',()=>open(false));
        document.querySelectorAll('[data-chat-open]').forEach(el=>el.addEventListener('click',()=>open(true)));
        async function submit(text) {
          if (busy || !text.trim()) return;
          busy=true; sendButton.disabled=true; msg(text,'user-msg'); input.value='';
          const pending=msg('Consultando…','bot-msg');
          try {
            const response=await fetch(form.dataset.endpoint,{method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json'},body:JSON.stringify({message:text})});
            const data=await response.json(); pending.textContent=data.reply || 'No se recibió una respuesta.';
          } catch(err) { pending.textContent='No fue posible conectar. Intenta nuevamente.'; }
          finally { busy=false;sendButton.disabled=false;messages.scrollTop=messages.scrollHeight; }
        }
        form.addEventListener('submit',e=>{e.preventDefault();submit(input.value);});
        document.querySelectorAll('[data-message]').forEach(el=>el.addEventListener('click',()=>submit(el.dataset.message)));
      });
    }
  };
})(Drupal, once);
