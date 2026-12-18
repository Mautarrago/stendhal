import assert from 'node:assert/strict';
import {createRequire} from 'node:module';
import '../public/pair-qr.js';
import '../public/pair-scan.js';
const require=createRequire(import.meta.url),jsQR=require('../public/vendor/jsQR.js');
const {parseCode}=globalThis.MidiaPairScan;
const base='https://example.com/midia/index.html';
assert.equal(parseCode('12345678',base),'12345678');
assert.equal(parseCode('https://example.com/midia/?pair=12345678',base),'12345678');
assert.equal(parseCode('https://example.com/midia/index.html?pair=12345678',base),'12345678');
for(const raw of ['https://evil.invalid/midia/?pair=12345678','https://example.com/other/?pair=12345678','https://example.com/midia/?pair=12345678&pair=87654321','https://example.com/midia/?pair=abcdef12','javascript:alert(1)','12345'])assert.equal(parseCode(raw,base),null);
for(const raw of ['12345678','https://p01--velkron-online--mql6sxcwcwzb.code.run/?pair=87654321']){
 const matrix=globalThis.MidiaPairQR.matrix(raw),unit=5,n=(matrix.length+8)*unit;
 const rgba=new Uint8ClampedArray(n*n*4);rgba.fill(255);
 for(let y=0;y<matrix.length;y++)for(let x=0;x<matrix.length;x++)if(matrix[y][x])for(let yy=0;yy<unit;yy++)for(let xx=0;xx<unit;xx++){const idx=((y+4)*unit+yy)*n*4+((x+4)*unit+xx)*4;rgba[idx]=rgba[idx+1]=rgba[idx+2]=0;}
 const result=jsQR(rgba,n,n,{inversionAttempts:'attemptBoth'});
 assert.equal(result?.data,raw);
 assert.ok(parseCode(result.data,'https://p01--velkron-online--mql6sxcwcwzb.code.run/'));
}
console.log('QR: leitura dos códigos reais e rejeição de URLs externas OK.');
