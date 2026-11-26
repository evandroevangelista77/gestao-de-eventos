CSS = r"""
:root{--ink:#1e293b;--mute:#64748b;--line:#e2e8f0;--bg:#f8fafc;--acc:#0f766e;--acc2:#ecfdf5;--warn:#b45309;--warnbg:#fffbeb;--card:#fff;--bad:#b91c1c;--badbg:#fef2f2}
@media (prefers-color-scheme: dark){:root:not([data-theme="light"]){--ink:#e2e8f0;--mute:#94a3b8;--line:#334155;--bg:#0f172a;--acc:#2dd4bf;--acc2:#052e2b;--warn:#fcd34d;--warnbg:#3b2f10;--card:#1e293b;--bad:#fca5a5;--badbg:#3b1d1d}}
:root[data-theme="dark"]{--ink:#e2e8f0;--mute:#94a3b8;--line:#334155;--bg:#0f172a;--acc:#2dd4bf;--acc2:#052e2b;--warn:#fcd34d;--warnbg:#3b2f10;--card:#1e293b;--bad:#fca5a5;--badbg:#3b1d1d}
*{box-sizing:border-box}
html{scroll-behavior:smooth}
body{margin:0;background:var(--bg);color:var(--ink);font:16px/1.65 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif}
.bar{position:sticky;top:0;z-index:20;display:flex;gap:12px;align-items:center;flex-wrap:wrap;padding:8px 20px;background:var(--card);border-bottom:1px solid var(--line);font-size:14px}
.bar b{color:var(--acc)}
.bar .sp{flex:1}
.bar button{font:inherit;padding:5px 12px;border:1px solid var(--line);background:var(--bg);color:var(--ink);border-radius:6px;cursor:pointer}
.bar button.pri{background:var(--acc);color:#fff;border-color:var(--acc)}
.bar progress{width:120px;height:8px}
.wrap{display:grid;grid-template-columns:290px 1fr;max-width:1320px;margin:0 auto}
nav{position:sticky;top:45px;height:calc(100vh - 45px);overflow:auto;padding:20px 16px;border-right:1px solid var(--line);background:var(--card);font-size:14px}
nav h2{font-size:15px;margin:0 0 10px;color:var(--acc)}
nav a{display:block;color:var(--ink);text-decoration:none;padding:3px 8px;border-radius:6px}
nav a:hover{background:var(--acc2)}
nav .sub{padding-left:22px;color:var(--mute);font-size:13px}
nav .grp{margin:12px 8px 2px;font-size:12px;text-transform:uppercase;letter-spacing:.05em;color:var(--mute)}
main{padding:32px 44px 90px;min-width:0}
h1{font-size:32px;margin:0 0 6px}
h2.sec{font-size:25px;margin:54px 0 8px;padding-top:14px;border-top:2px solid var(--line);scroll-margin-top:60px}
h3{font-size:20px;margin:30px 0 6px;scroll-margin-top:60px}
h4{font-size:16px;margin:20px 0 4px}
p,li{max-width:78ch}
.lead{font-size:18px;color:var(--mute)}
.note,.warn,.bad{padding:12px 16px;border-radius:6px;margin:16px 0;max-width:78ch}
.note{background:var(--acc2);border-left:4px solid var(--acc)}
.warn{background:var(--warnbg);border-left:4px solid var(--warn)}
.bad{background:var(--badbg);border-left:4px solid var(--bad)}
ol.steps{list-style:none;padding:0;counter-reset:passo}
ol.steps>li{counter-increment:passo;display:grid;grid-template-columns:34px 1fr;gap:12px;margin:10px 0}
ol.steps>li::before{content:counter(passo);width:28px;height:28px;border-radius:50%;background:var(--acc);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:13px}
table{border-collapse:collapse;width:100%;margin:12px 0 22px;font-size:14.5px;background:var(--card)}
th,td{text-align:left;padding:8px 10px;border-bottom:1px solid var(--line);vertical-align:top}
th{background:var(--bg);font-weight:600}
td.campo{white-space:nowrap;font-weight:600}
main a{color:var(--acc)}
code{background:var(--line);padding:1px 5px;border-radius:4px;font-size:13.5px}
.tag{display:inline-block;font-size:12px;padding:1px 9px;border-radius:999px;background:var(--line);margin-right:4px}
.phase{border:1px solid var(--line);border-radius:12px;background:var(--card);padding:6px 24px 18px;margin:34px 0}
.phase h3{margin-top:18px;font-size:22px}
.phase .meta{display:flex;gap:8px;flex-wrap:wrap;margin:6px 0 10px}
.phase .meta span{font-size:13px;padding:2px 10px;border-radius:999px;background:var(--acc2);color:var(--acc);border:1px solid var(--line)}
.num{display:inline-flex;width:34px;height:34px;border-radius:50%;background:var(--acc);color:#fff;align-items:center;justify-content:center;font-size:16px;margin-right:8px;vertical-align:middle}
figure{margin:18px 0 26px;background:var(--bg);border:1px solid var(--line);border-radius:10px;padding:10px;max-width:100%;outline:none}
figure img{display:block;max-width:100%;height:auto;border-radius:6px;border:1px solid var(--line);margin:0 auto}
figcaption{font-size:14px;color:var(--mute);margin-top:8px}
figcaption b.n{color:var(--acc)}
figure .how{display:none}
figure.vazio img{display:none}
figure.vazio .drop{display:block}
figure .drop{display:none;padding:34px 16px;text-align:center;border:2px dashed var(--line);border-radius:6px;color:var(--mute);font-size:14px;cursor:pointer}
figure.vazio:focus .drop,figure.vazio.over .drop{border-color:var(--acc);color:var(--acc)}
figure.vazio .how{display:block;margin:8px 4px 0;font-size:13px;color:var(--mute)}
figure .drop small{display:block;margin-top:6px}
@media print{.bar,nav,figure .how{display:none!important}.wrap{display:block}main{padding:0}.phase{break-inside:avoid-page}}
@media (max-width:900px){.wrap{grid-template-columns:1fr}nav{position:static;height:auto;border-right:0;border-bottom:1px solid var(--line)}main{padding:20px 16px 60px}}
"""

JS = r"""
(function(){
  var figs=[].slice.call(document.querySelectorAll('figure[data-fig]'));
  var total=figs.length, dbName='manual-ciclo-prints', db=null;
  function openDB(cb){try{var r=indexedDB.open(dbName,1);r.onupgradeneeded=function(){r.result.createObjectStore('p');};r.onsuccess=function(){db=r.result;cb();};r.onerror=function(){cb();};}catch(e){cb();}}
  function put(k,v){try{if(db)db.transaction('p','readwrite').objectStore('p').put(v,k);}catch(e){}}
  function del(k){try{if(db)db.transaction('p','readwrite').objectStore('p').delete(k);}catch(e){}}
  function count(){var n=figs.filter(function(f){return !f.classList.contains('vazio');}).length;var el=document.getElementById('cnt');if(el)el.textContent=n+' de '+total+' prints';var p=document.getElementById('prog');if(p){p.max=total;p.value=n;}}
  function setImg(f,src,save){var img=f.querySelector('img');img.onerror=null;img.onload=function(){f.classList.remove('vazio');count();};img.src=src;if(save)put(f.dataset.fig,src);}
  function shrink(file,cb){var r=new FileReader();r.onload=function(){var im=new Image();im.onload=function(){var m=1700,w=im.width,h=im.height;if(w>m){h=Math.round(h*m/w);w=m;}var c=document.createElement('canvas');c.width=w;c.height=h;var x=c.getContext('2d');x.fillStyle='#fff';x.fillRect(0,0,w,h);x.drawImage(im,0,0,w,h);cb(c.toDataURL('image/jpeg',0.88));};im.src=r.result;};r.readAsDataURL(file);}
  function take(f,file){if(!file||file.type.indexOf('image/')!==0)return;shrink(file,function(u){setImg(f,u,true);});}
  figs.forEach(function(f){
    var img=f.querySelector('img');
    f.tabIndex=0;
    var d=document.createElement('div');d.className='drop';d.innerHTML='Print a inserir: <b>'+f.dataset.print+'</b><small>Clique aqui e cole (Cmd+V), arraste a imagem ou escolha o arquivo.</small>';
    f.insertBefore(d,f.firstChild);
    var inp=document.createElement('input');inp.type='file';inp.accept='image/*';inp.hidden=true;f.appendChild(inp);
    d.addEventListener('click',function(){f.focus();inp.click();});
    inp.addEventListener('change',function(){take(f,inp.files[0]);});
    f.addEventListener('paste',function(e){var it=[].slice.call((e.clipboardData||{}).items||[]).filter(function(i){return i.type.indexOf('image/')===0;})[0];if(it){e.preventDefault();take(f,it.getAsFile());}});
    f.addEventListener('dragover',function(e){e.preventDefault();f.classList.add('over');});
    f.addEventListener('dragleave',function(){f.classList.remove('over');});
    f.addEventListener('drop',function(e){e.preventDefault();f.classList.remove('over');take(f,e.dataTransfer.files[0]);});
    img.onerror=function(){f.classList.add('vazio');count();};
    if(img.complete&&!img.naturalWidth){f.classList.add('vazio');}
    img.addEventListener('dblclick',function(){if(f.dataset.user&&confirm('Remover este print?')){}});
  });
  openDB(function(){
    figs.forEach(function(f){
      if(!db)return;
      try{var q=db.transaction('p').objectStore('p').get(f.dataset.fig);q.onsuccess=function(){if(q.result&&f.classList.contains('vazio')){setImg(f,q.result,false);}};}catch(e){}
    });
    setTimeout(count,400);
  });
  count();
  window.cfExport=function(){
    var c=document.documentElement.cloneNode(true);
    ['.bar','script'].forEach(function(s){[].slice.call(c.querySelectorAll(s)).forEach(function(n){n.remove();});});
    [].slice.call(c.querySelectorAll('figure .drop,figure input')).forEach(function(n){n.remove();});
    [].slice.call(c.querySelectorAll('figure')).forEach(function(f){f.removeAttribute('tabindex');var i=f.querySelector('img');if(i)i.removeAttribute('onerror');});
    var html='<!doctype html>\n'+c.outerHTML;
    var a=document.createElement('a');a.href=URL.createObjectURL(new Blob([html],{type:'text/html'}));a.download='manual-ciclo-financeiro-completo.html';document.body.appendChild(a);a.click();a.remove();
  };
  window.cfClear=function(){if(!confirm('Apagar os prints guardados neste navegador?'))return;try{indexedDB.deleteDatabase(dbName);}catch(e){}location.reload();};
})();
"""

CSS += r"""
figure{margin:26px 0 34px;padding:0;background:var(--card);border:2px solid var(--acc);border-radius:14px;box-shadow:0 10px 30px rgba(0,0,0,.28);overflow:hidden}
figure img{display:block;max-width:100%;height:auto;margin:0 auto;border:0;border-radius:0;cursor:zoom-in;background:#05080f}
figure.sm img{max-width:100%}
figcaption{margin:0;padding:12px 18px;font-size:15px;line-height:1.45;color:var(--ink);background:var(--acc2);border-top:2px solid var(--acc)}
figcaption b.n{display:inline-block;margin-right:8px;padding:1px 10px;border-radius:999px;background:var(--acc);color:#fff;font-size:13px}
.lb{position:fixed;inset:0;z-index:100;background:rgba(2,6,12,.92);display:none;align-items:flex-start;justify-content:center;overflow:auto;padding:24px;cursor:zoom-out}
.lb.on{display:flex}
.lb img{max-width:none;width:auto;max-height:none;box-shadow:0 0 0 2px var(--acc),0 20px 60px #000;border-radius:6px}
.lb span{position:fixed;top:14px;right:22px;color:#fff;font-size:14px;background:rgba(0,0,0,.5);padding:4px 12px;border-radius:999px}
"""
LB = r"""
(function(){
  var lb=document.createElement('div');lb.className='lb';lb.innerHTML='<span>Clique ou Esc para fechar</span><img alt="">';document.body.appendChild(lb);
  var im=lb.querySelector('img');
  function close(){lb.classList.remove('on');}
  lb.addEventListener('click',close);
  document.addEventListener('keydown',function(e){if(e.key==='Escape')close();});
  [].slice.call(document.querySelectorAll('figure img')).forEach(function(i){
    i.title='Clique para ampliar';
    i.addEventListener('click',function(){im.src=i.src;lb.classList.add('on');lb.scrollTop=0;});
  });
})();
"""
