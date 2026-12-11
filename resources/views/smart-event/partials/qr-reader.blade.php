{{-- Pembaca QR bersama untuk Meja Registrasi dan Kiosk HP. --}}
<script src="{{ asset('vendor/jsqr/jsQR.js') }}"></script>
<script>
window.seQrReader = video => {
const canvas=document.createElement('canvas'),ctx=canvas.getContext('2d',{willReadFrequently:true});
// Pembaca QR bawaan browser dipanaskan dulu saat halaman dibuka (pemakaian pertamanya bisa beberapa detik).
// Sampai siap, dan sesekali sebagai cadangan, jsQR yang membaca.
let detector=null;window.BarcodeDetector?.getSupportedFormats().then(async formats=>{if(!formats.includes('qr_code'))return;const warm=new BarcodeDetector({formats:['qr_code']});const blank=document.createElement('canvas');blank.width=blank.height=64;blank.getContext('2d').fillRect(0,0,64,64);await warm.detect(blank);detector=warm}).catch(()=>{});
let frame=0;
const readQr=async()=>{frame++;if(detector){try{const found=await detector.detect(video);if(found[0])return found[0].rawValue;if(frame%4)return null}catch{detector=null}}
// Bergantian: potongan tengah beresolusi penuh (kartu kecil atau jauh), lalu seluruh gambar (kartu di tepi).
const w=video.videoWidth,h=video.videoHeight,center=detector?frame%8===0:frame%2===0,side=Math.round(Math.min(w,h)*0.75);
const sw=center?side:w,sh=center?side:h,scale=Math.min(1,(center?640:800)/sw);canvas.width=Math.round(sw*scale);canvas.height=Math.round(sh*scale);
ctx.drawImage(video,(w-sw)/2,(h-sh)/2,sw,sh,0,0,canvas.width,canvas.height);
return window.jsQR(ctx.getImageData(0,0,canvas.width,canvas.height).data,canvas.width,canvas.height,{inversionAttempts:'dontInvert'})?.data||null};
return readQr;
};
</script>
