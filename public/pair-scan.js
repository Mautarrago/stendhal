(function(root){
'use strict';
function parseCode(value,base){
 if(typeof value!=='string')return null;
 const raw=value.trim();
 if(/^[0-9]{8}$/.test(raw))return raw;
 try{
  const site=new URL('./',base),u=new URL(raw);
  if(u.origin!==site.origin||u.username||u.password||![site.pathname,site.pathname+'index.html'].includes(u.pathname))return null;
  const codes=u.searchParams.getAll('pair');
  return codes.length===1&&/^[0-9]{8}$/.test(codes[0])?codes[0]:null;
 }catch{return null;}
}
root.MidiaPairScan={parseCode};
if(typeof document==='undefined')return;
const dialog=document.querySelector('#pairScanner'),video=document.querySelector('#pairCamera'),status=document.querySelector('#pairScanStatus'),photo=document.querySelector('#pairPhoto');
if(!dialog||!video||!status||!photo)return;
const canvas=document.createElement('canvas'),ctx=canvas.getContext('2d',{willReadFrequently:true});
let stream=null,target=null,frame=0,generation=0,previous=0,photoBusy=false;
function say(message){status.textContent=message;}
function stopCamera(){
 if(frame)cancelAnimationFrame(frame);frame=0;
 if(stream){stream.getTracks().forEach(t=>t.stop());stream=null;}
 video.pause();video.srcObject=null;video.hidden=true;
}
function cleanup(){generation++;stopCamera();target=null;photoBusy=false;photo.value='';}
function close(){cleanup();if(dialog.open)dialog.close();}
function accept(text){
 const code=parseCode(text,location.href);
 if(!code){say('Este QR Code não é de vinculação do MídiaTV. Aponte para o código da televisão.');return false;}
 if(target?.isConnected){target.value=code;target.dispatchEvent(new Event('input',{bubbles:true}));target.dispatchEvent(new Event('change',{bubbles:true}));}
 close();return true;
}
function decode(source,width,height,maxWidth=960){
 if(!ctx||typeof root.jsQR!=='function'||width<1||height<1)return null;
 const scale=Math.min(1,maxWidth/Math.max(width,height));
 canvas.width=Math.max(1,Math.round(width*scale));canvas.height=Math.max(1,Math.round(height*scale));
 ctx.drawImage(source,0,0,canvas.width,canvas.height);
 const pixels=ctx.getImageData(0,0,canvas.width,canvas.height);
 return root.jsQR(pixels.data,pixels.width,pixels.height,{inversionAttempts:'attemptBoth'})?.data||null;
}
function scan(ts){
 if(!dialog.open||!stream)return;
 if(!photoBusy&&ts-previous>=250&&video.readyState>=2){
  previous=ts;
  try{const value=decode(video,video.videoWidth,video.videoHeight);if(value&&accept(value))return;}catch{say('Não foi possível ler a câmera. Use a foto ou digite o código.');stopCamera();return;}
 }
 frame=requestAnimationFrame(scan);
}
async function startCamera(gen){
 if(!navigator.mediaDevices?.getUserMedia){say('Câmera indisponível neste navegador. Selecione uma foto ou digite o código de 8 números.');return;}
 try{
  const media=await navigator.mediaDevices.getUserMedia({video:{facingMode:{ideal:'environment'},width:{ideal:1280},height:{ideal:720}},audio:false});
  if(gen!==generation||!dialog.open){media.getTracks().forEach(t=>t.stop());return;}
  stream=media;video.srcObject=media;video.hidden=false;
  await video.play();
  if(gen!==generation||!dialog.open)return;
  say('Aproxime o QR Code e mantenha a câmera parada.');
  previous=0;frame=requestAnimationFrame(scan);
 }catch(e){if(gen!==generation||!dialog.open)return;stopCamera();say('Não foi possível abrir a câmera. Verifique a permissão ou selecione uma foto do QR Code.');}
}
function open(input){
 if(!input||!input.isConnected)return;
 if(typeof dialog.showModal!=='function'){alert('Neste navegador, utilize os 8 números da TV.');return;}
 cleanup();target=input;const gen=generation;
 if(!dialog.open)dialog.showModal();
 if(typeof root.jsQR!=='function'){say('Leitor indisponível. Atualize o painel ou digite o código.');return;}
 say('Permita o acesso à câmera quando solicitado…');startCamera(gen);
}
photo.addEventListener('change',async()=>{
 const file=photo.files?.[0];if(!file||!dialog.open)return;
 if(file.size>20*1024*1024){say('Selecione uma imagem de até 20 MB.');return;}
 const gen=generation;photoBusy=true;const url=URL.createObjectURL(file);
 try{
  const img=new Image();img.src=url;await img.decode();
  if(gen!==generation||!dialog.open)return;
  const value=decode(img,img.naturalWidth,img.naturalHeight,1600);
  if(!value)say('QR Code não encontrado na foto. Tente uma imagem mais próxima e nítida.');
  else accept(value);
 }catch{if(gen===generation)say('Imagem não suportada. Tente uma foto JPG ou PNG, ou digite os números.');}
 finally{URL.revokeObjectURL(url);if(gen===generation){photoBusy=false;photo.value='';}}
});
document.addEventListener('click',e=>{const button=e.target.closest?.('[data-scan-code]');if(button)open(button.closest('form')?.elements.code);});
document.querySelector('#pairScanClose').addEventListener('click',close);
dialog.addEventListener('cancel',e=>{e.preventDefault();close();});
dialog.addEventListener('close',()=>{if(!dialog.open)cleanup();});
window.addEventListener('pagehide',close);
document.addEventListener('visibilitychange',()=>{if(document.hidden&&dialog.open)close();});
})(typeof window!=='undefined'?window:globalThis);
