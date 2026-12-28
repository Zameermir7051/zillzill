(function(){
 var addForm=document.getElementById('pdp-add-form');
 var buyBtn=document.getElementById('pdp-buy-now-btn');
 var stickyBuy=document.getElementById('pdp-sticky-buy');
 var sizeInput=document.getElementById('pdp-size-input');
 var stockEl=document.getElementById('pdp-stock-status');
 var sizeSel=document.querySelector('[data-size-selector]');
 var pills=sizeSel?Array.from(sizeSel.querySelectorAll('[data-size-pill]')):[];
 pills.forEach(function(pill){
  pill.addEventListener('click',function(){
   var st=Number(pill.dataset.stock)||0;
   if(buyBtn)buyBtn.disabled=(st<=0);
   if(stickyBuy)stickyBuy.hidden=(st<=0);
  });
 });
 if(stickyBuy){
  stickyBuy.addEventListener('click',function(){
   var sz=(sizeInput&&sizeInput.value||'').trim();
   if(!sz){
    if(stockEl){stockEl.classList.remove('is-in','is-low');stockEl.classList.add('is-out');stockEl.textContent='Please select a size first.';}
    if(sizeSel)sizeSel.scrollIntoView({behavior:'smooth',block:'center'});
    if(pills[0])pills[0].focus();
    return;
   }
   if(buyBtn&&buyBtn.disabled)return;
   if(addForm&&buyBtn){if(typeof addForm.requestSubmit==='function')addForm.requestSubmit(buyBtn);else buyBtn.click();}
  });
 }
})();
