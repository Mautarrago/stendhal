'use strict';
(function(root){
 const defaults={mode:'complete',news:true,weather:true,ad:true,interval:600,duration:5};
 const cfg=m=>({...defaults,...(m?.display||{})});
 const enabled=m=>!!m?.enabled;
 function settings(stage,m){
  const d=cfg(m),complete=d.mode==='complete',side=complete&&(d.weather||d.ad),news=complete&&d.news;
  stage.classList.toggle('vertical',m?.orientation==='vertical'&&m?.group?.mode!=='wall');
  stage.classList.toggle('no-side',!side);stage.classList.toggle('no-news',!news);
  stage.classList.toggle('no-weather',complete&&!d.weather&&d.ad);
  const wall=m?.group?.mode==='wall';stage.classList.toggle('wall',wall);
  stage.style.setProperty('--tile-x',String(wall?m.group.slot%2:0));stage.style.setProperty('--tile-y',String(wall?Math.floor(m.group.slot/2):0));
 }
 function modulo(n,d){return ((n%d)+d)%d;}
 function durations(entries,defaultSeconds=15){return entries.map(e=>Math.max(1,Number(e.duration)||Number(defaultSeconds)||15)*1000);}
 function timeline(entries,elapsed,layout={},defaultSeconds=15){
  if(!entries.length)return {entry:null,position:0,brand:false,remaining:0};
  const interval=Math.max(60000,(layout.interval||600)*1000),ad=Math.max(3000,(layout.duration||5)*1000);
  let clock=Math.max(0,elapsed),brand=false;
  if(layout.mode==='brand'&&layout.ad){const cycle=interval+ad,phase=modulo(clock,cycle);brand=phase>=interval;clock=Math.floor(clock/cycle)*interval+Math.min(phase,interval);}
  const ds=durations(entries,defaultSeconds),total=ds.reduce((a,b)=>a+b,0);let offset=modulo(clock,total),i=0;
  while(i<entries.length-1&&offset>=ds[i])offset-=ds[i++];
  const remaining=ds[i]-offset;return {entry:entries[i],position:offset/1000,remaining,brand};
 }
 function sidebarVisible(m,elapsed){const d=cfg(m),h=m?.house_ad||{};if(!enabled(m)||d.mode!=='complete'||!d.ad||h.enabled===false)return false;if(!d.weather)return true;const w=(h.weather_seconds||60)*1000,a=(h.ad_seconds||15)*1000;return modulo(elapsed,w+a)>=w;}
 function fillBrand(m,node,url=''){const h=m?.house_ad||{};node.querySelector('.full-brand-title').textContent=h.title||'ANUNCIE AQUI!';node.querySelector('.full-brand-description').textContent=h.description||'Sua empresa na televisão.';node.querySelector('.full-brand-contact').textContent=h.contact||'Contrate mídia na TV';const image=node.querySelector('img');if(url){if(image.getAttribute('src')!==url)image.src=url;image.hidden=false;node.classList.add('with-image');}else{image.removeAttribute('src');image.hidden=true;node.classList.remove('with-image');}}
 const api={cfg,settings,timeline,sidebarVisible,fillBrand};
 root.MidiaDisplay=api;if(typeof module!=='undefined'&&module.exports)module.exports=api;
})(typeof window!=='undefined'?window:globalThis);
