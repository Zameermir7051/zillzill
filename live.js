(() => {
 const badge=document.querySelector('[data-notify-count]');
 if(badge){let previous=Number(badge.textContent)||0;const check=async()=>{try{const url=badge.dataset.notifyScope==='admin'?'/notifications.php?scope=admin':'/notifications.php';const r=await fetch(url,{credentials:'same-origin',cache:'no-store'});if(!r.ok)return;const x=await r.json();badge.textContent=x.unread;badge.hidden=!x.unread;if(x.unread>previous){let box=document.querySelector('.live-alert');if(!box){box=document.createElement('a');box.className='live-alert';box.href=badge.closest('a')?.href||'/?page=notifications';box.setAttribute('role','status');document.body.append(box)}box.textContent='New notifications ('+x.unread+'). View updates.';setTimeout(()=>box.remove(),8000)}previous=x.unread;}catch(_){}};setInterval(()=>{if(!document.hidden)check()},30000);document.addEventListener('visibilitychange',()=>{if(!document.hidden)check()});}
 document.querySelectorAll('[data-confirm]').forEach(b=>b.addEventListener('click',e=>{if(!confirm(b.dataset.confirm))e.preventDefault()}));

 // Navbar search & menu
 const searchBar=document.getElementById('nav-search-bar');
 const searchToggles=Array.from(document.querySelectorAll('[data-search-toggle]'));
 const searchClose=document.querySelector('[data-search-close]');
 const setSearch=open=>{if(!searchBar||!searchToggles.length)return;searchBar.hidden=!open;searchToggles.forEach(t=>t.setAttribute('aria-expanded',String(open)));if(open){const nav=document.querySelector('.live-nav');if(nav&&nav.classList.contains('open')){nav.classList.remove('open');const mt=document.querySelector('[data-menu]');if(mt)mt.setAttribute('aria-expanded','false');}const inp=searchBar.querySelector('input[type="search"]');if(inp)setTimeout(()=>{inp.focus();inp.select();},10);}};
 if(searchToggles.length&&searchBar){searchToggles.forEach(t=>t.addEventListener('click',()=>setSearch(searchBar.hidden)));if(searchClose)searchClose.addEventListener('click',()=>setSearch(false));document.addEventListener('keydown',e=>{if(e.key==='Escape'&&!searchBar.hidden)setSearch(false);});}
 document.querySelectorAll('[data-nav-back]').forEach(a=>a.addEventListener('click',e=>{try{if(window.history.length>1&&document.referrer&&new URL(document.referrer).origin===window.location.origin){e.preventDefault();window.history.back();}}catch(_){}}));
 const toggle=document.querySelector('[data-menu]');if(toggle)toggle.addEventListener('click',()=>{setSearch(false);const nav=document.querySelector('.live-nav');nav.classList.toggle('open');toggle.setAttribute('aria-expanded',nav.classList.contains('open'))});
 document.addEventListener('click',e=>{document.querySelectorAll('.nav-dropdown[open]').forEach(d=>{if(!d.contains(e.target))d.removeAttribute('open');});});

 // Password toggle & confirm validation
 document.querySelectorAll('[data-pw-toggle]').forEach(btn=>btn.addEventListener('click',()=>{const inp=btn.closest('.pw-wrap')?.querySelector('input');if(!inp)return;const show=inp.type==='password';inp.type=show?'text':'password';btn.classList.toggle('is-visible',show);btn.setAttribute('aria-pressed',String(show));btn.setAttribute('aria-label',show?'Hide password':'Show password');}));
 document.querySelectorAll('form').forEach(form=>{const pw=form.querySelector('input[name="password"]'),cf=form.querySelector('input[name="password_confirm"]');if(!pw||!cf)return;const sync=()=>{if(pw.value||cf.value){cf.setCustomValidity(pw.value===cf.value?'':'Passwords do not match.');}else{cf.setCustomValidity('');}};pw.addEventListener('input',sync);cf.addEventListener('input',sync);form.addEventListener('submit',sync);});

 // Auto-submit Sort & Category Filter modal
 document.querySelectorAll('[data-auto-submit]').forEach(el=>el.addEventListener('change',()=>{const f=el.closest('form');if(f)f.submit();}));
 const fModal=document.getElementById('cat-filter-modal');
 const fOpen=document.querySelector('[data-filter-open]');
 const setFilter=open=>{if(!fModal||!fOpen)return;fModal.hidden=!open;fOpen.setAttribute('aria-expanded',String(open));document.body.style.overflow=open?'hidden':'';};
 if(fModal&&fOpen){fOpen.addEventListener('click',()=>setFilter(true));fModal.querySelectorAll('[data-filter-close]').forEach(b=>b.addEventListener('click',()=>setFilter(false)));fModal.addEventListener('click',e=>{if(e.target===fModal)setFilter(false);});document.addEventListener('keydown',e=>{if(e.key==='Escape'&&!fModal.hidden)setFilter(false);});}

 // Toast helper
 const toastEl=document.getElementById('zz-toast');
 let toastTimer=null;
 const showToast=msg=>{if(!toastEl)return;toastEl.textContent=msg;toastEl.hidden=false;clearTimeout(toastTimer);toastTimer=setTimeout(()=>{toastEl.hidden=true;},2800);};
 const esc=s=>String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
 const csrfToken=document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')||'';

 // Rating bar widths (CSP-safe via CSSOM)
 document.querySelectorAll('.rbar-fill[data-width]').forEach(el=>{el.style.width=(Number(el.dataset.width)||0)+'%';});

 // 1. Multi-image Gallery + Hover Zoom + Fullscreen Lightbox
 const gallery=document.querySelector('[data-gallery]');
 if(gallery){
  const mainImg=document.getElementById('pdp-main-img');
  const stage=gallery.querySelector('[data-zoom-stage]');
  const thumbs=Array.from(gallery.querySelectorAll('[data-gallery-thumb]'));
  const counter=gallery.querySelector('[data-gallery-counter]');
  const slides=thumbs.length?thumbs.map(t=>({src:t.dataset.src,alt:t.dataset.alt})):[{src:mainImg?.src||'',alt:mainImg?.alt||''}];
  let activeIdx=0;
  const lb=document.getElementById('pdp-lightbox');
  const lbImg=document.getElementById('pdp-lightbox-img');
  const lbStage=lb?.querySelector('[data-lightbox-stage]');

  const showSlide=idx=>{
   activeIdx=(idx+slides.length)%slides.length;
   const cur=slides[activeIdx];
   if(mainImg&&cur){mainImg.src=cur.src;mainImg.alt=cur.alt;}
   if(lbImg&&cur){lbImg.src=cur.src;lbImg.alt=cur.alt;}
   if(counter)counter.textContent=(activeIdx+1)+' / '+slides.length;
   thumbs.forEach((t,i)=>t.classList.toggle('is-active',i===activeIdx));
  };
  thumbs.forEach((t,i)=>t.addEventListener('click',()=>showSlide(i)));
  gallery.querySelector('[data-gallery-prev]')?.addEventListener('click',e=>{e.stopPropagation();showSlide(activeIdx-1);});
  gallery.querySelector('[data-gallery-next]')?.addEventListener('click',e=>{e.stopPropagation();showSlide(activeIdx+1);});

  // Hover pan zoom on desktop
  if(stage&&mainImg){
   stage.addEventListener('mousemove',e=>{
    if(window.matchMedia('(hover: none)').matches)return;
    const rect=stage.getBoundingClientRect();
    const x=((e.clientX-rect.left)/rect.width)*100;
    const y=((e.clientY-rect.top)/rect.height)*100;
    mainImg.style.transformOrigin=x.toFixed(1)+'% '+y.toFixed(1)+'%';
    stage.classList.add('is-zooming');
   });
   stage.addEventListener('mouseleave',()=>{stage.classList.remove('is-zooming');mainImg.style.transformOrigin='center center';});
  }

  // Lightbox zoom
  const setLb=open=>{if(!lb)return;lb.hidden=!open;document.body.style.overflow=open?'hidden':'';if(!open&&lbStage)lbStage.classList.remove('is-zoomed');};
  stage?.addEventListener('click',e=>{if(e.target.closest('button'))return;setLb(true);});
  gallery.querySelector('[data-lightbox-open]')?.addEventListener('click',()=>setLb(true));
  lb?.querySelector('[data-lightbox-close]')?.addEventListener('click',()=>setLb(false));
  lb?.querySelector('[data-lightbox-prev]')?.addEventListener('click',e=>{e.stopPropagation();showSlide(activeIdx-1);});
  lb?.querySelector('[data-lightbox-next]')?.addEventListener('click',e=>{e.stopPropagation();showSlide(activeIdx+1);});
  lbStage?.addEventListener('click',()=>lbStage.classList.toggle('is-zoomed'));
  lb?.addEventListener('click',e=>{if(e.target===lb)setLb(false);});
  document.addEventListener('keydown',e=>{
   if(!lb||lb.hidden)return;
   if(e.key==='Escape')setLb(false);
   else if(e.key==='ArrowLeft')showSlide(activeIdx-1);
   else if(e.key==='ArrowRight')showSlide(activeIdx+1);
  });
 }

 // 2. Size-specific Availability + Back-in-Stock Toggle + Sticky Mobile CTA
 const sizeSel=document.querySelector('[data-size-selector]');
 if(sizeSel){
  const pills=Array.from(sizeSel.querySelectorAll('[data-size-pill]'));
  const stockEl=document.getElementById('pdp-stock-status');
  const addForm=document.getElementById('pdp-add-form');
  const addBtn=document.getElementById('pdp-add-btn');
  const sizeInput=document.getElementById('pdp-size-input');
  const qtyInput=document.getElementById('pdp-qty-input');
  const bisBox=document.getElementById('pdp-bis-box');
  const bisSizeLabel=document.getElementById('pdp-bis-size-label');
  const bisSizeInput=document.getElementById('pdp-bis-size-input');
  const stickySize=document.getElementById('pdp-sticky-size');
  const stickyCta=document.getElementById('pdp-sticky-cta');
  let selectedStock=sizeInput&&sizeInput.value?(Number(pills.find(p=>p.dataset.size===sizeInput.value)?.dataset.stock)||0):-1;

  pills.forEach(pill=>pill.addEventListener('click',()=>{
   pills.forEach(p=>{p.classList.remove('is-selected');p.setAttribute('aria-checked','false');});
   pill.classList.add('is-selected');
   pill.setAttribute('aria-checked','true');
   const sz=pill.dataset.size||'';
   const st=Number(pill.dataset.stock)||0;
   selectedStock=st;
   if(sizeInput)sizeInput.value=sz;
   if(bisSizeLabel)bisSizeLabel.textContent=sz;
   if(bisSizeInput)bisSizeInput.value=sz;
   if(qtyInput){qtyInput.max=String(Math.max(1,Math.min(20,st)));if(Number(qtyInput.value)>st&&st>0)qtyInput.value='1';}
   if(stockEl){
    stockEl.classList.remove('is-in','is-low','is-out');
    if(st<=0){stockEl.classList.add('is-out');stockEl.textContent='Size '+sz+' is currently out of stock.';}
    else if(st<=3){stockEl.classList.add('is-low');stockEl.textContent='Hurry — only '+st+' left in size '+sz+'.';}
    else{stockEl.classList.add('is-in');stockEl.textContent='In stock ('+st+' available in size '+sz+') · Ready to ship';}
   }
   if(addBtn)addBtn.disabled=(st<=0);
   if(addForm)addForm.hidden=(st<=0);
   if(bisBox)bisBox.hidden=(st>0);
   if(stickySize)stickySize.textContent='Size '+sz+(st<=0?' (Out)':'');
   if(stickyCta)stickyCta.textContent=st<=0?'Notify me':'Add to bag';
  }));

  if(addForm){
   addForm.addEventListener('submit',e=>{
    const sz=(sizeInput?.value||'').trim();
    if(!sz){
     e.preventDefault();
     if(stockEl){stockEl.classList.remove('is-in','is-low');stockEl.classList.add('is-out');stockEl.textContent='Please select a size first.';}
     sizeSel.scrollIntoView({behavior:'smooth',block:'center'});
     if(pills[0])pills[0].focus();
     return;
    }
    if(selectedStock<=0){
     e.preventDefault();
     if(addBtn)addBtn.disabled=true;
     if(bisBox){bisBox.hidden=false;bisBox.scrollIntoView({behavior:'smooth',block:'center'});}
    }
   });
  }

  if(stickyCta){
   stickyCta.addEventListener('click',()=>{
    const sz=(sizeInput?.value||'').trim();
    if(!sz){
     if(stockEl){stockEl.classList.remove('is-in','is-low');stockEl.classList.add('is-out');stockEl.textContent='Please select a size first.';}
     sizeSel.scrollIntoView({behavior:'smooth',block:'center'});
     if(pills[0])pills[0].focus();
     return;
    }
    if(selectedStock<=0){
     if(bisBox){bisBox.hidden=false;bisBox.scrollIntoView({behavior:'smooth',block:'center'});bisBox.querySelector('input[type="email"]')?.focus();}
     return;
    }
    if(addForm){if(typeof addForm.requestSubmit==='function')addForm.requestSubmit();else addForm.submit();}
   });
  }
 }

 // 3. Size Chart Modal & Unit Toggle
 const scModal=document.getElementById('size-chart-modal');
 const setSc=open=>{if(!scModal)return;scModal.hidden=!open;document.body.style.overflow=open?'hidden':'';};
 document.querySelectorAll('[data-sizechart-open]').forEach(b=>b.addEventListener('click',()=>setSc(true)));
 scModal?.querySelectorAll('[data-sizechart-close]').forEach(b=>b.addEventListener('click',()=>setSc(false)));
 scModal?.addEventListener('click',e=>{if(e.target===scModal)setSc(false);});
 document.addEventListener('keydown',e=>{if(e.key==='Escape'&&scModal&&!scModal.hidden)setSc(false);});
 scModal?.querySelectorAll('[data-unit-toggle]').forEach(btn=>btn.addEventListener('click',()=>{
  const unit=btn.dataset.unitToggle;
  scModal.querySelectorAll('[data-unit-toggle]').forEach(b=>b.classList.toggle('is-active',b===btn));
  scModal.querySelectorAll('[data-unit-table]').forEach(t=>{t.hidden=t.dataset.unitTable!==unit;});
 }));

 // 4. PIN Code Delivery Checker (PDP + Checkout live delivery date)
 const pinRe=/^[1-9][0-9]{5}$/;
 const pinForm=document.querySelector('[data-pin-form]');
 if(pinForm){
  const pinInput=pinForm.querySelector('input[name="pin"]');
  const resEl=document.querySelector('[data-pin-result]');
  if(pinInput&&resEl){
   pinInput.addEventListener('input',()=>{
    resEl.hidden=true;resEl.classList.remove('is-error');resEl.textContent='';
   });
  }
  pinForm.addEventListener('submit',async e=>{
   e.preventDefault();
   const pin=(pinInput?.value||'').trim();
   const sub=pinForm.dataset.subtotal||'0';
   if(!resEl)return;
   resEl.hidden=false;resEl.classList.remove('is-error');
   if(!pinRe.test(pin)){
    resEl.classList.add('is-error');
    resEl.textContent='Please enter a valid 6-digit Indian PIN code (cannot start with 0).';
    return;
   }
   resEl.textContent='Checking delivery availability...';
   try{
    const r=await fetch('/api.php?action=pincode&pin='+encodeURIComponent(pin)+'&subtotal='+encodeURIComponent(sub),{credentials:'same-origin'});
    const d=await r.json();
    if(!d.ok){resEl.classList.add('is-error');resEl.textContent=d.error||'Invalid PIN code.';return;}
    resEl.innerHTML='<div class="pdp-pin-ok"><strong>✓ Delivery to '+esc(d.pin)+' ('+esc(d.zone)+')</strong><span>Estimated delivery: <b>'+esc(d.eta)+'</b> · '+esc(d.speed)+'</span><div class="pdp-pin-meta"><span>• '+esc(d.cod_text)+'</span><span>• '+esc(d.shipping)+'</span><span>• '+esc(d.returns)+'</span></div></div>';
   }catch(_){resEl.classList.add('is-error');resEl.textContent='Could not check PIN code right now. Please try again.';}
  });
 }

 const chkPin=document.querySelector('[data-checkout-pin]');
 if(chkPin){
  const etaBox=document.getElementById('checkout-eta-box');
  const sumEta=document.getElementById('checkout-summary-eta');
  let chkPinReq=0;
  chkPin.addEventListener('input',async()=>{
   const pin=chkPin.value.trim();
   if(!etaBox)return;
   if(pin.length<6){
    etaBox.hidden=true;etaBox.classList.remove('is-error');etaBox.textContent='';
    if(sumEta)sumEta.textContent='Enter your 6-digit PIN for delivery date';
    return;
   }
   if(!pinRe.test(pin)){
    etaBox.hidden=false;etaBox.classList.add('is-error');
    etaBox.textContent='Invalid PIN code — Indian PIN codes must be 6 digits and start with 1–9.';
    if(sumEta)sumEta.textContent='Enter a valid 6-digit Indian PIN';
    return;
   }
   const reqId=++chkPinReq;
   etaBox.hidden=false;etaBox.classList.remove('is-error');
   etaBox.textContent='Checking estimated delivery date...';
   try{
    const r=await fetch('/api.php?action=pincode&pin='+encodeURIComponent(pin)+'&subtotal='+encodeURIComponent(chkPin.dataset.subtotal||'0'),{credentials:'same-origin'});
    const d=await r.json();
    if(reqId!==chkPinReq)return;
    if(!d.ok){etaBox.classList.add('is-error');etaBox.textContent=d.error||'Invalid PIN code.';return;}
    etaBox.innerHTML='<strong>Estimated delivery: '+esc(d.eta)+'</strong> <span>('+esc(d.zone)+' · '+esc(d.speed)+')</span>';
    if(sumEta)sumEta.textContent='Est. delivery: '+d.eta;
   }catch(_){if(reqId===chkPinReq){etaBox.hidden=true;}}
  });
 }

 // 5. Product Sharing (Web Share API + Dropdown Fallback + Copy Link)
 const shareBtn=document.querySelector('[data-share-trigger]');
 const shareMenu=document.querySelector('[data-share-menu]');
 if(shareBtn&&shareMenu){
  shareBtn.addEventListener('click',async e=>{
   e.stopPropagation();
   const title=shareBtn.dataset.shareTitle||document.title;
   const url=shareBtn.dataset.shareUrl||window.location.href;
   if(navigator.share&&window.matchMedia('(max-width: 768px)').matches){
    try{await navigator.share({title,url});return;}catch(_){}
   }
   const open=shareMenu.hidden;
   shareMenu.hidden=!open;
   shareBtn.setAttribute('aria-expanded',String(open));
  });
  document.addEventListener('click',e=>{if(!shareMenu.hidden&&!shareMenu.contains(e.target)&&e.target!==shareBtn){shareMenu.hidden=true;shareBtn.setAttribute('aria-expanded','false');}});
  shareMenu.querySelectorAll('[data-share-copy]').forEach(btn=>btn.addEventListener('click',async()=>{
   const url=btn.dataset.shareCopy||window.location.href;
   try{await navigator.clipboard.writeText(url);showToast('Product link copied!');}catch(_){showToast('Copy link: '+url);}
   shareMenu.hidden=true;shareBtn.setAttribute('aria-expanded','false');
  }));
 }

 // 6. Quick Product Preview Modal
 const qvModal=document.getElementById('qv-modal');
 const qvBody=document.getElementById('qv-body');
 const setQv=open=>{if(!qvModal)return;qvModal.hidden=!open;document.body.style.overflow=open?'hidden':'';};
 if(qvModal&&qvBody){
  qvModal.querySelectorAll('[data-qv-close]').forEach(b=>b.addEventListener('click',()=>setQv(false)));
  qvModal.addEventListener('click',e=>{if(e.target===qvModal)setQv(false);});
  document.addEventListener('keydown',e=>{if(e.key==='Escape'&&!qvModal.hidden)setQv(false);});

  const openQuickView=async pid=>{
   setQv(true);
   qvBody.innerHTML='<div class="qv-loading">Loading preview...</div>';
   try{
    const r=await fetch('/api.php?action=quickview&id='+encodeURIComponent(pid),{credentials:'same-origin'});
    const d=await r.json();
    if(!d.ok||!d.product){qvBody.innerHTML='<div class="qv-loading">Product unavailable.</div>';return;}
    const p=d.product;
    const firstAvail=p.sizes.length===1?p.sizes[0]:{size:'',stock:-1};
    const thumbsHtml=p.images.length>1?'<div class="qv-thumbs">'+p.images.map((im,i)=>'<button type="button" class="qv-thumb'+(i===0?' is-active':'')+'" data-qv-thumb="'+i+'" data-src="'+esc(im.url)+'"><img src="'+esc(im.url)+'" alt=""></button>').join('')+'</div>':'';
    const sizesHtml=p.sizes.map(s=>'<button type="button" class="size-pill'+(s.size===firstAvail.size?' is-selected':'')+(s.stock<=0?' is-oos':'')+(s.status==='low'?' is-low':'')+'" data-qv-size="'+esc(s.size)+'" data-qv-stock="'+s.stock+'"><span class="size-pill-code">'+esc(s.size)+'</span>'+(s.stock<=0?'<span class="size-pill-sub">Out</span>':(s.status==='low'?'<span class="size-pill-sub">'+s.stock+' left</span>':''))+'</button>').join('');
    const ratingHtml=p.rating&&p.rating.count>0?'<div class="small">★ '+esc(p.rating.avg)+' ('+p.rating.count+' reviews)</div>':'';
    qvBody.innerHTML='<div class="qv-grid"><div><img class="qv-main-img" id="qv-main-img" src="'+esc(p.images[0]?.url||'')+'" alt="'+esc(p.name)+'">'+thumbsHtml+'</div><div class="qv-info"><div class="eyebrow">'+esc(p.sku)+'</div><h2 id="qv-title">'+esc(p.name)+'</h2>'+ratingHtml+'<div class="pdp-price-row"><span class="price">'+esc(p.price)+'</span>'+(p.compare?'<del>'+esc(p.compare)+'</del>':'')+(p.discount>=5?'<span class="pdp-discount-badge">'+p.discount+'% OFF</span>':'')+'</div><div class="small">Colour: '+esc(p.color)+'</div><p class="qv-desc">'+esc(p.description.slice(0,180))+(p.description.length>180?'...':'')+'</p><div class="size-pill-grid">'+sizesHtml+'</div><p class="pdp-stock-status '+(firstAvail.stock<=0?'is-out':(firstAvail.stock<=3?'is-low':'is-in'))+'" id="qv-stock-msg">'+(firstAvail.size===''?'Select a size to check availability.':(firstAvail.stock<=0?'Out of stock in '+esc(firstAvail.size):(firstAvail.stock<=3?'Only '+firstAvail.stock+' left in '+esc(firstAvail.size):'In stock · Ready to ship')))+'</p><form method="post" action="/" class="qv-actions"><input type="hidden" name="csrf" value="'+esc(csrfToken)+'"><input type="hidden" name="action" value="add"><input type="hidden" name="id" value="'+p.id+'"><input type="hidden" name="qty" value="1"><input type="hidden" name="size" id="qv-size-input" value="'+esc(firstAvail.size)+'"><button type="submit" class="btn" id="qv-add-btn"'+(firstAvail.stock<=0?' disabled':'')+'>'+(firstAvail.size===''?'Select a size':'Add to bag')+'</button><a class="btn light" href="'+esc(p.url)+'">View full details</a></form></div></div>';

    qvBody.querySelectorAll('[data-qv-thumb]').forEach(t=>t.addEventListener('click',()=>{
     const mi=document.getElementById('qv-main-img');if(mi)mi.src=t.dataset.src||'';
     qvBody.querySelectorAll('[data-qv-thumb]').forEach(x=>x.classList.toggle('is-active',x===t));
    }));
    qvBody.querySelectorAll('[data-qv-size]').forEach(sp=>sp.addEventListener('click',()=>{
     qvBody.querySelectorAll('[data-qv-size]').forEach(x=>x.classList.toggle('is-selected',x===sp));
     const sz=sp.dataset.qvSize||'';const st=Number(sp.dataset.qvStock)||0;
     const si=document.getElementById('qv-size-input');if(si)si.value=sz;
     const btn=document.getElementById('qv-add-btn');if(btn){btn.disabled=(st<=0);btn.textContent=st<=0?'Out of stock':'Add to bag';}
     const msg=document.getElementById('qv-stock-msg');
     if(msg){msg.classList.remove('is-in','is-low','is-out');msg.classList.add(st<=0?'is-out':(st<=3?'is-low':'is-in'));msg.textContent=st<=0?'Out of stock in '+sz:(st<=3?'Only '+st+' left in '+sz:'In stock · Ready to ship');}
    }));
   }catch(_){qvBody.innerHTML='<div class="qv-loading">Could not load preview. Please try again.</div>';}
  };

  document.addEventListener('click',e=>{
   const btn=e.target.closest('[data-quickview]');
   if(!btn)return;
   e.preventDefault();
   openQuickView(btn.dataset.quickview);
  });
 }

 // 7. Recently Viewed Products (localStorage persistence + hydration)
 const REC_KEY='zz_recent_products';
 const getRecent=()=>{try{const raw=JSON.parse(localStorage.getItem(REC_KEY)||'[]');return Array.isArray(raw)?raw.map(Number).filter(n=>n>0):[];}catch(_){return [];}};
 const trackEl=document.querySelector('[data-track-recent]');
 if(trackEl){
  const pid=Number(trackEl.dataset.trackRecent)||0;
  if(pid>0){
   const next=[pid,...getRecent().filter(x=>x!==pid)].slice(0,10);
   try{localStorage.setItem(REC_KEY,JSON.stringify(next));}catch(_){}
  }
 }
 document.querySelectorAll('[data-recent-shelf]').forEach(async shelf=>{
  const grid=shelf.querySelector('[data-recent-grid]');
  if(!grid||grid.children.length>0)return;
  const exclude=Number(shelf.dataset.recentExclude)||0;
  const ids=getRecent().filter(x=>x!==exclude).slice(0,4);
  if(!ids.length)return;
  try{
   const r=await fetch('/api.php?action=recent&ids='+encodeURIComponent(ids.join(','))+'&exclude='+exclude,{credentials:'same-origin'});
   const d=await r.json();
   if(!d.ok||!d.items||!d.items.length)return;
   grid.innerHTML=d.items.map(x=>'<article class="card"><div class="card-media"><a class="photo" href="'+esc(x.url)+'"><img loading="lazy" src="'+esc(x.image)+'" alt="'+esc(x.name)+'">'+(x.stock?'':'<span class="pill">Sold out</span>')+'</a><button type="button" class="card-qv-btn" data-quickview="'+x.id+'" aria-label="Quick preview '+esc(x.name)+'">Quick view</button></div><div class="card-info"><a class="name" href="'+esc(x.url)+'">'+esc(x.name)+'</a><div class="card-meta-row"><span class="small">'+esc(x.color)+'</span>'+(x.rating&&x.rating.count?'<span class="card-rating"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2.5l2.9 6 6.6.9-4.8 4.6 1.2 6.5L12 17.4 6.1 20.5l1.2-6.5L2.5 9.4l6.6-.9L12 2.5z"/></svg>'+esc(x.rating.avg)+' <em>('+x.rating.count+')</em></span>':'')+'</div><div class="price">'+esc(x.price)+(x.compare?' <del>'+esc(x.compare)+'</del>':'')+'</div></div></article>').join('');
   shelf.hidden=false;
  }catch(_){}
 });

 // 8. Accessible Modal Focus Trap (Filter, Quick View, Size Chart, Lightbox)
 const focusableSel='a[href],button:not([disabled]),input:not([disabled]):not([type="hidden"]),select:not([disabled]),textarea:not([disabled]),[tabindex]:not([tabindex="-1"])';
 const modalIds=['cat-filter-modal','qv-modal','size-chart-modal','pdp-lightbox'];
 let lastTrigger=null;
 const getOpenModal=()=>modalIds.map(id=>document.getElementById(id)).find(el=>el&&!el.hidden)||null;
 document.addEventListener('click',e=>{
  if(e.target.closest('[data-filter-open],[data-quickview],[data-sizechart-open],[data-lightbox-open]')){
   lastTrigger=document.activeElement;
   setTimeout(()=>{
    const m=getOpenModal();
    if(m){const f=m.querySelector(focusableSel);if(f)f.focus();}
   },40);
  }
 });
 document.addEventListener('keydown',e=>{
  const m=getOpenModal();
  if(!m)return;
  if(e.key==='Escape'&&lastTrigger&&typeof lastTrigger.focus==='function'){
   setTimeout(()=>{if(!getOpenModal())lastTrigger.focus();},20);
   return;
  }
  if(e.key!=='Tab')return;
  const items=Array.from(m.querySelectorAll(focusableSel)).filter(el=>el.offsetParent!==null);
  if(!items.length)return;
  const first=items[0],last=items[items.length-1];
  if(e.shiftKey){
   if(document.activeElement===first||!m.contains(document.activeElement)){e.preventDefault();last.focus();}
  }else{
   if(document.activeElement===last||!m.contains(document.activeElement)){e.preventDefault();first.focus();}
  }
 });

 // 9. Live Search Autocomplete & Spelling Suggestions + Printable Invoice
 document.querySelectorAll('[data-search-autocomplete]').forEach(inp=>{
  const box=document.getElementById(inp.dataset.searchAutocomplete||'');
  if(!box)return;
  let timer=null,reqSeq=0;
  const hide=()=>{box.hidden=true;box.innerHTML='';};
  inp.addEventListener('input',()=>{
   const q=inp.value.trim();
   clearTimeout(timer);
   if(q.length<2){hide();return;}
   timer=setTimeout(async()=>{
    const id=++reqSeq;
    try{
     const r=await fetch('/api.php?action=suggest&q='+encodeURIComponent(q),{credentials:'same-origin'});
     const d=await r.json();
     if(id!==reqSeq||!d.ok)return;
     const parts=[];
     if(d.suggestion){
      parts.push('<div class="suggest-dym">Did you mean <a href="/?page=shop&q='+encodeURIComponent(d.suggestion)+'"><strong>'+esc(d.suggestion)+'</strong></a>?</div>');
     }
     if(d.categories&&d.categories.length){
      parts.push('<div class="suggest-cats">'+d.categories.map(c=>'<a class="suggest-cat-pill" href="'+esc(c.url)+'">'+esc(c.label)+'</a>').join('')+'</div>');
     }
     if(d.items&&d.items.length){
      parts.push('<div class="suggest-items">'+d.items.map(it=>'<a class="suggest-item" href="'+esc(it.url)+'"><img src="'+esc(it.image)+'" alt=""><div><strong>'+esc(it.name)+'</strong><span>'+esc(it.color)+' · '+esc(it.price)+'</span></div></a>').join('')+'</div>');
     }
     if(!parts.length){hide();return;}
     box.innerHTML=parts.join('');
     box.hidden=false;
    }catch(_){hide();}
   },180);
  });
  document.addEventListener('click',e=>{if(!box.hidden&&!box.contains(e.target)&&e.target!==inp)hide();});
  inp.addEventListener('keydown',e=>{if(e.key==='Escape')hide();});
 });

 document.querySelectorAll('[data-print-invoice]').forEach(btn=>btn.addEventListener('click',()=>window.print()));

 // 10. Admin product form: auto SKU by category/subcategory + dynamic per-size stock boxes
 document.querySelectorAll('[data-admin-product-form]').forEach(form=>{
  const catSel=form.querySelector('[data-admin-cat-select]');
  const skuInp=form.querySelector('[data-admin-sku-input]');
  const skuBtn=form.querySelector('[data-admin-sku-regen]');
  const applyAutoSku=()=>{
   if(!catSel||!skuInp)return;
   const opt=catSel.options[catSel.selectedIndex];
   if(opt&&opt.dataset.skuNext)skuInp.value=opt.dataset.skuNext;
  };
  if(catSel&&skuInp){
   catSel.addEventListener('change',()=>{if(skuInp.dataset.autoSku==='1')applyAutoSku();});
   skuInp.addEventListener('input',()=>{skuInp.dataset.autoSku=skuInp.value.trim()===''?'1':'0';});
   if(skuBtn)skuBtn.addEventListener('click',()=>{skuInp.dataset.autoSku='1';applyAutoSku();});
  }

  const sizeCbs=Array.from(form.querySelectorAll('[data-admin-size-cb]'));
  const stockWrap=form.querySelector('[data-admin-size-stock-wrap]');
  const totalOut=form.querySelector('[data-admin-total-stock]');
  const totalInp=form.querySelector('[data-admin-total-stock-input]');
  if(sizeCbs.length&&stockWrap){
   const stockCache={};
   stockWrap.querySelectorAll('[data-size-stock-for]').forEach(lbl=>{
    const sz=lbl.dataset.sizeStockFor||'';
    const inp=lbl.querySelector('[data-size-stock-input]');
    if(sz&&inp)stockCache[sz]=inp.value;
   });
   const syncTotal=()=>{
    let sum=0;
    stockWrap.querySelectorAll('[data-size-stock-input]').forEach(inp=>{
     const n=parseInt(inp.value,10);
     if(!isNaN(n)&&n>0)sum+=n;
    });
    if(totalOut)totalOut.textContent=String(sum);
    if(totalInp)totalInp.value=String(sum);
   };
   const rebuildStock=()=>{
    const checked=sizeCbs.filter(cb=>cb.checked).map(cb=>cb.value);
    stockWrap.innerHTML='';
    if(!checked.length){
     const p=document.createElement('p');
     p.className='small error';
     p.textContent='Select at least one size above.';
     stockWrap.appendChild(p);
     syncTotal();
     return;
    }
    checked.forEach(sz=>{
     const lbl=document.createElement('label');
     lbl.className='admin-size-stock-item';
     lbl.dataset.sizeStockFor=sz;
     const sp=document.createElement('span');
     sp.textContent=sz;
     const inp=document.createElement('input');
     inp.type='number';
     inp.name='size_stock['+sz+']';
     inp.min='0';
     inp.max='1000000';
     inp.required=true;
     inp.dataset.sizeStockInput='';
     inp.value=Object.prototype.hasOwnProperty.call(stockCache,sz)?stockCache[sz]:'0';
     inp.addEventListener('input',()=>{stockCache[sz]=inp.value;syncTotal();});
     lbl.appendChild(sp);
     lbl.appendChild(inp);
     stockWrap.appendChild(lbl);
    });
    syncTotal();
   };
   stockWrap.addEventListener('input',e=>{
    const inp=e.target.closest('[data-size-stock-input]');
    if(!inp)return;
    const lbl=inp.closest('[data-size-stock-for]');
    if(lbl&&lbl.dataset.sizeStockFor)stockCache[lbl.dataset.sizeStockFor]=inp.value;
    syncTotal();
   });
   sizeCbs.forEach(cb=>cb.addEventListener('change',rebuildStock));
   syncTotal();
   form.addEventListener('submit',e=>{
    if(!sizeCbs.some(cb=>cb.checked)){
     e.preventDefault();
     sizeCbs[0].focus();
     alert('Please select at least one size.');
    }
   });
  }
 });

 // 11. Category & subcategory horizontal slider controls
 document.querySelectorAll('[data-cat-slider]').forEach(wrap=>{
  const track=wrap.querySelector('[data-slider-track]');
  const prev=wrap.querySelector('[data-slider-prev]');
  const next=wrap.querySelector('[data-slider-next]');
  if(!track||!prev||!next)return;
  const syncBtns=()=>{
   const maxScroll=track.scrollWidth-track.clientWidth;
   prev.hidden=track.scrollLeft<=4;
   next.hidden=maxScroll<=4||track.scrollLeft>=maxScroll-4;
  };
  const step=()=>Math.max(220,Math.round(track.clientWidth*0.75));
  prev.addEventListener('click',()=>track.scrollBy({left:-step(),behavior:'smooth'}));
  next.addEventListener('click',()=>track.scrollBy({left:step(),behavior:'smooth'}));
  track.addEventListener('scroll',syncBtns,{passive:true});
  window.addEventListener('resize',syncBtns);
  syncBtns();
 });
})();
