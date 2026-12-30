{{-- Desain layar undian; acuan awal: docs/smart-event/mockups/doorprize.html --}}
<style>
@verbatim
*{box-sizing:border-box;margin:0;padding:0}
:root{--g:#0b6b43;--gd:#084c30;--gold:#e0a526;--ink:#123326}
body{font-family:system-ui,-apple-system,"Segoe UI",sans-serif;color:var(--ink);background:#f6f3e8}
.stage{min-height:100vh;position:relative;overflow:hidden;display:flex;flex-direction:column;align-items:center;text-align:center;padding:0 20px 18px;background:radial-gradient(circle at 50% 30%,#fff 0,#fbf8ee 45%,#eee8d3 100%)}
.stage:fullscreen{overflow:auto}
.bunting{position:absolute;top:0;left:0;width:100%;height:58px;pointer-events:none}
.bunting path.flag{transform-box:fill-box;transform-origin:50% 0;animation:wave 2.4s ease-in-out infinite alternate}
@keyframes wave{from{transform:skewX(-16deg) scaleY(.92)}to{transform:skewX(16deg) scaleY(1.04)}}
.logos{display:flex;gap:18px;justify-content:center;align-items:center;margin-top:52px}
.logo{width:clamp(70px,11vh,108px);aspect-ratio:1;border-radius:18px;background:#fff;box-shadow:0 6px 20px #0b6b4322;display:flex;align-items:center;justify-content:center;cursor:pointer;overflow:hidden;border:0;font:600 12px/1.3 system-ui,sans-serif;color:#8a968f;padding:6px}
.logo.empty{border:2px dashed #b9c6bd;background:#ffffffa0;box-shadow:none}
.logo img{width:100%;height:100%;object-fit:contain}
.stage:fullscreen .logo.empty{visibility:hidden}
.event{margin-top:10px;font-size:clamp(12px,1.5vw,19px);font-weight:700;letter-spacing:.24em;text-transform:uppercase;color:var(--g)}
.title{font-size:clamp(28px,6.4vh,70px);font-weight:900;line-height:1.1;color:var(--gd)}
.prize{margin-top:8px;font-size:clamp(17px,2.2vw,28px);font-weight:800;border-bottom:4px solid var(--gold);padding:2px 16px 6px}
button{font:700 15px/1.2 system-ui,-apple-system,sans-serif;border:0;border-radius:12px;cursor:pointer;padding:12px 20px;background:#e7eee9;color:var(--ink)}
button:disabled{opacity:.45;cursor:not-allowed}
.card{margin:16px 0;width:min(96%,900px);background:var(--gd);color:#fff;border-radius:26px;padding:22px 16px 20px;box-shadow:0 22px 50px #084c3040;border-top:8px solid var(--gold);position:relative}
.congrats{font-weight:800;letter-spacing:.2em;color:#ffd978;font-size:clamp(13px,1.6vw,20px);min-height:1.4em;text-transform:uppercase}
.code{display:flex;justify-content:center;align-items:center;gap:clamp(5px,1vw,12px);margin:10px 0}
.box{background:#fff;color:var(--gd);border-radius:14px;height:clamp(78px,17vh,150px);display:flex;align-items:center;justify-content:center;font-weight:900;font-variant-numeric:tabular-nums;font-size:clamp(46px,11vh,100px);transition:box-shadow .25s,transform .25s}
.box.pre{min-width:clamp(110px,18vw,230px);font-size:clamp(38px,9vh,80px);padding:0 12px}
.box.dig{width:clamp(60px,9.5vw,112px)}
.dash{font-size:clamp(30px,6vh,60px);font-weight:900;color:#ffffff90}
.box.roll{color:#4f8a70;box-shadow:inset 0 14px 18px -12px #0006,inset 0 -14px 18px -12px #0006}
.box.done{box-shadow:0 0 0 4px var(--gold);transform:translateY(-3px)}
.name{font-size:clamp(20px,3.6vh,40px);font-weight:800;min-height:1.3em}
.org{font-size:clamp(13px,2vh,20px);color:#b9d8c9;min-height:1.3em}
.actions{display:flex;gap:12px;flex-wrap:wrap;justify-content:center;align-items:center}
.draw{font-size:clamp(18px,2.2vw,26px);padding:16px 54px;background:var(--g);color:#fff;border-radius:14px;box-shadow:0 10px 24px #0b6b4355}
.draw:not(:disabled):hover{background:var(--gd)}
.repeat{background:#fff;border:2px solid var(--g);color:var(--g);padding:14px 22px}
.hint{margin-top:10px;font-size:13px;color:#5c6f64;min-height:1.3em}
.draw.step{background:var(--gold);color:#3a2600;box-shadow:0 10px 24px #e0a52655}
.draw.step:not(:disabled):hover{background:#c98f14}
.mb label{display:flex;gap:10px;padding:10px 0;cursor:pointer}
.dock{margin-top:auto;padding-top:14px;display:flex;gap:10px;flex-wrap:wrap;justify-content:center}
.dock button{font-size:13px;padding:10px 16px}
.confetti{position:fixed;top:-20px;width:10px;height:15px;z-index:9;pointer-events:none;animation:fall linear forwards}
@keyframes fall{to{transform:translate(var(--x),110vh) rotate(720deg)}}
dialog{margin:auto;border:0;border-radius:18px;padding:0;width:min(94vw,560px);color:var(--ink);box-shadow:0 30px 80px #0007}
dialog::backdrop{background:#06291a99;backdrop-filter:blur(4px)}
.mh{display:flex;justify-content:space-between;align-items:center;padding:14px 20px;background:var(--g);color:#fff;font-weight:800;font-size:18px}
.mh button{background:#ffffff30;color:#fff;padding:6px 13px}
.mb{padding:18px 20px;max-height:65vh;overflow:auto;text-align:left}
.row{display:flex;align-items:center;gap:8px;padding:10px 0;border-bottom:1px solid #e6ece9}
.row .grow{flex:1;min-width:0;overflow-wrap:anywhere}.row small{display:block;color:#6b7a72}
.row button{padding:7px 13px;font-size:13px}
.row button.del{background:#fde8e4;color:#b3261e}
form.add{display:grid;grid-template-columns:1fr 90px auto;gap:8px;margin-bottom:8px}
input[type=text],input[type=number],input:not([type]){font:inherit;padding:10px 12px;border:1px solid #cdd6d1;border-radius:10px;min-width:0}
.save{background:var(--g);color:#fff}
.empty-note{color:#6b7a72;padding:14px 0}
@media(max-width:560px){form.add{grid-template-columns:1fr 80px}form.add button{grid-column:1/-1}.box.pre{min-width:84px}}
@media(prefers-reduced-motion:reduce){*{transition:none!important;animation:none!important}.confetti,.star{display:none}}
.stage>*:not(.bg):not(.bunting):not(.confetti):not(dialog){position:relative;z-index:1}
.bg{position:absolute;inset:0;overflow:hidden;pointer-events:none;z-index:0}
.pattern{position:absolute;inset:-96px;opacity:.09;background:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='96' height='96' fill='none' stroke='%230b6b43' stroke-width='1.5'%3E%3Cpath d='M28 28h40v40H28zM48 20l28 28-28 28-28-28zM0 48h20M76 48h20M48 0v20M48 76v20'/%3E%3C/svg%3E");animation:drift 16s linear infinite}
@keyframes drift{to{transform:translate(96px,96px)}}
.wave{position:absolute;left:0;bottom:0;width:200%;height:clamp(120px,24vh,230px);animation:slide linear infinite}
.w1{animation-duration:19s}.w2{animation-duration:14s;animation-direction:reverse}.w3{animation-duration:24s}
@keyframes slide{to{transform:translateX(-50%)}}
.star{position:absolute;width:var(--s);height:var(--s);background:#e0a526;clip-path:polygon(50% 0,61% 39%,100% 50%,61% 61%,50% 100%,39% 61%,0 50%,39% 39%);animation:twinkle 3.6s ease-in-out infinite}
@keyframes twinkle{0%,100%{opacity:0;transform:scale(.4) rotate(0)}50%{opacity:.9;transform:scale(1) rotate(45deg)}}
.dock button{background:#fff;box-shadow:0 4px 12px #0003}
.head{width:100%;max-width:1500px;display:flex;justify-content:space-between;align-items:center;gap:20px;flex-wrap:wrap;margin-top:62px;padding:0 clamp(0px,2vw,32px)}
.head .titles{text-align:left}
.head .event{margin-top:0}
.head .prize{display:inline-block;margin-top:6px;padding:2px 0 6px}
.head .logos{margin:0 0 0 auto;justify-content:flex-end}
.card{width:min(98%,1320px);margin:auto 0;padding:14px 16px}
.code{gap:clamp(6px,1.4vw,22px)}
.box{height:clamp(110px,33vh,360px);border-radius:22px}
.box.pre{min-width:clamp(100px,26vw,420px);font-size:min(17vh,10vw);padding:0 16px}
.box.dig{width:clamp(56px,15vw,240px);font-size:min(26vh,17vw)}
.dash{font-size:clamp(34px,10vh,100px)}
.name{font-size:clamp(22px,5vh,58px);line-height:1.2}
.org{font-size:clamp(13px,2.4vh,28px)}
.actions{margin-top:14px}
.dock{margin-top:0}
@media(max-width:700px){.box.pre{min-width:90px}.head .titles{width:100%;text-align:center}.head .logos{margin:0 auto}}
.card .prize{display:inline-block;background:var(--gold);color:#3a2600;border:0;border-radius:99px;margin:0 0 8px;padding:7px 30px;font-size:clamp(17px,3vh,34px)}
.box{height:clamp(110px,30vh,340px)}
.box.dig{font-size:min(24vh,17vw)}
.box{position:relative}
.box.done{background:linear-gradient(160deg,#ffe38a,#f4bd3a 55%,#e0a526);color:#084c30;transform:none;box-shadow:0 0 0 4px #fff3c4,0 10px 24px #0005;animation:land .7s cubic-bezier(.25,1.4,.5,1)}
@keyframes land{0%{transform:perspective(700px) rotateX(-90deg) scale(.9)}55%{transform:perspective(700px) rotateX(14deg) scale(1.1)}100%{transform:none}}
.box.done::before{content:"";position:absolute;inset:0;border-radius:inherit;border:4px solid #ffd978;pointer-events:none;animation:ring .9s ease-out .25s both}
@keyframes ring{from{opacity:1;transform:scale(1)}to{opacity:0;transform:scale(1.22)}}
.box.done::after{content:"";position:absolute;inset:0;border-radius:inherit;pointer-events:none;background:linear-gradient(110deg,transparent 35%,#ffffffd0 50%,transparent 65%) 0 0/300% 100% no-repeat;animation:sweep 1s ease-out .35s both}
@keyframes sweep{from{background-position:100% 0}to{background-position:0 0}}
@media(prefers-reduced-motion:reduce){.box.done::before,.box.done::after{display:none}}
.wheel{display:none;margin:2px auto 0;max-width:100%}
.stage.roda .wheel{display:block}
.stage.roda .code,.stage.roda #step{display:none}
.choice{display:block;width:100%;text-align:left;margin-bottom:10px;padding:16px 18px;border:2px solid #c9d8cf;background:#fff}
.choice small{display:block;font-weight:400;color:#6b7a72;margin-top:3px}
.choice.on{border-color:var(--g);background:#eaf5ef}
.stage.roda .actions{margin-top:10px}
.stage.roda .head{margin-top:56px}
/* model roda: isi di kiri, setengah roda setinggi layar menempel di kanan */
.stage.roda{align-items:flex-start;padding-left:clamp(20px,3vw,56px);padding-right:calc(var(--wr,0px) + 28px);text-align:left}
.stage.roda>canvas.wheel{position:absolute!important;right:0;top:56px;margin:0;max-width:none;z-index:2}
.stage.roda .head{margin-top:60px;padding:0;flex-direction:column;align-items:flex-start;gap:12px}
.stage.roda .head .logos{order:-1;margin:0;justify-content:flex-start}
.stage.roda .head .titles{width:auto;text-align:left}
.stage.roda .logo{width:clamp(60px,10vh,96px)}
.stage.roda .card{width:100%;margin:auto 0;text-align:center;padding:22px 16px}
.stage.roda .name{font-size:clamp(26px,min(7vh,4.6vw),76px);margin-top:8px;min-height:2.4em;display:flex;align-items:center;justify-content:center}
.stage.roda .actions,.stage.roda .dock{align-self:stretch;justify-content:flex-start}
.stage.roda .actions .draw{width:100%}
.stage.roda .dock{margin-top:14px}
/* roda besar (hampir setengah halaman) dan kolom kiri yang rata */
.stage.roda{height:100vh;min-height:640px;overflow:hidden;padding-bottom:22px}
.stage.roda>canvas.wheel{top:0}
.stage.roda .bunting{z-index:1}
.stage.roda .head{margin-top:58px}
.stage.roda .card{margin:auto 0 0;padding:24px 20px}
.stage.roda .actions{margin-top:14px}
.stage.roda .actions .draw{padding:20px}
.stage.roda .dock{display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin:12px 0 auto;padding:0}
.stage.roda .dock button{font-size:14px;padding:13px 8px}
/* kotak pemenang, dipakai kedua model */
.stage .card{border:3px solid var(--gold);border-radius:28px;overflow:hidden;
 background:radial-gradient(circle at 50% 0,#ffd97838,transparent 60%),url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='48' height='48' fill='none' stroke='%23ffd978' stroke-opacity='.13'%3E%3Cpath d='M14 14h20v20H14zM24 10l14 14-14 14-14-14z'/%3E%3C/svg%3E"),linear-gradient(150deg,#12915e,#0a5c3b 48%,#04291a);
 box-shadow:0 0 0 6px #fff,0 0 0 8px #e0a52680,0 24px 50px #04291a55}
.stage .card::before{content:"";position:absolute;inset:9px;border:1px solid #ffd97888;border-radius:19px;pointer-events:none}
.stage .card::after{content:"";position:absolute;inset:0;pointer-events:none;background:linear-gradient(115deg,transparent 40%,#ffffff24 50%,transparent 60%) 0 0/300% 100% no-repeat;animation:glint 6s ease-in-out infinite}
@keyframes glint{0%{background-position:100% 0}45%,100%{background-position:0 0}}
.stage .card:has(.congrats:not(:empty)){animation:halo 1.1s ease-in-out infinite alternate}
@keyframes halo{to{box-shadow:0 0 0 6px #fff,0 0 0 10px #f4bd3a,0 0 44px 8px #f4bd3acc}}
.stage .card .prize{background:linear-gradient(#ffe38a,#e8ab2b);padding:8px 44px;border-radius:0;clip-path:polygon(0 0,100% 0,calc(100% - 16px) 50%,100% 100%,0 100%,16px 50%)}
.stage .congrats{display:flex;align-items:center;justify-content:center;gap:12px}
.stage .congrats:not(:empty)::before,.stage .congrats:not(:empty)::after{content:"✦ ";width:clamp(40px,7vw,110px);height:1px;background:linear-gradient(90deg,transparent,#ffd978,transparent);font-size:0}
.stage .name:not(:empty){background:linear-gradient(#fffdf2 35%,#ffd978);-webkit-background-clip:text;background-clip:text;color:transparent;filter:drop-shadow(0 4px 2px #0007)}
.stage.roda .name:empty::before{content:"🎁";font-size:1.4em}
.stage .org:not(:empty){display:inline-block;background:#00000038;border:1px solid #ffd97855;border-radius:99px;padding:4px 18px;color:#e4f5ec}
.stage.roda .card{padding:30px 26px 24px}
.stage:not(.roda) .card{padding:20px 18px 18px}
.stage:not(.roda) .org:not(:empty){margin-top:4px}
/* tombol tahan dan bar kekuatan */
.stage.roda .actions .draw{touch-action:none;user-select:none;-webkit-user-select:none}
.stage.roda .actions .draw.charging{transform:scale(.98);background:var(--gd)}
.power{display:none}
.stage.roda .power{display:flex;align-items:center;gap:10px;align-self:stretch;margin-top:12px;font-size:13px;font-weight:700;color:var(--gd)}
.power .bar{flex:1;display:grid;grid-template-columns:repeat(10,1fr);gap:4px}
.power .bar i{height:18px;border-radius:5px;background:#084c3018}
.power .bar i.on:nth-child(-n+10){background:#2e9e6b}
.power .bar i.on:nth-child(n+5){background:#e0a526}
.power .bar i.on:nth-child(n+8){background:#e8590c}
.power output{min-width:64px;text-align:right;font-variant-numeric:tabular-nums}
/* menu kecil satu baris di bawah */
.stage.roda .card{margin-top:auto}
.stage.roda .power{margin-bottom:auto}
.stage.roda .dock{display:flex;flex-wrap:nowrap;align-self:stretch;gap:5px;margin:10px 0 0;padding:0}
.stage.roda .dock button{flex:1 1 auto;white-space:nowrap;font-size:11.5px;font-weight:600;padding:7px 5px;background:#ffffffa8;box-shadow:none;border-radius:8px;color:#2c4a3c}
.stage.roda .dock button:hover:not(:disabled){background:#fff}
.stage.roda{padding-bottom:12px}
@media(max-height:760px){.stage.roda .head{margin-top:52px;gap:6px}.stage.roda .logo{width:56px}.stage.roda .title{font-size:40px}.stage.roda .card{padding:18px 20px 14px}.stage.roda .name{min-height:2em;margin-top:0}.stage.roda .actions{margin-top:14px}.stage.roda .actions .draw{padding:14px}}
@media(max-height:760px){
.stage:not(.roda){padding-bottom:10px}
.stage:not(.roda) .head{margin-top:52px}
.stage:not(.roda) .logo{width:62px}
.stage:not(.roda) .event{font-size:13px}
.stage:not(.roda) .title{font-size:38px}
.stage:not(.roda) .card{margin:auto 0;padding:14px 14px 10px}
.stage:not(.roda) .card .prize{margin-bottom:4px;padding:5px 40px;font-size:17px}
.stage:not(.roda) .congrats{font-size:13px}
.stage:not(.roda) .code{margin:6px 0}
.stage:not(.roda) .box{height:24vh}
.stage:not(.roda) .box.dig{font-size:min(19vh,17vw)}
.stage:not(.roda) .box.pre{font-size:min(14vh,10vw)}
.stage:not(.roda) .name{font-size:26px}
.stage:not(.roda) .org{font-size:13px}
.stage:not(.roda) .actions{margin-top:14px}
.stage:not(.roda) .actions .draw{padding:12px 40px;font-size:19px}
.stage:not(.roda) .dock{margin-top:0;padding-top:10px}
.stage:not(.roda) .dock button{padding:7px 12px;font-size:12px}
}
.mb .ask{display:flex;gap:10px;justify-content:flex-end;margin-top:16px}
#askText{line-height:1.5}
#mAsk .ask button{min-width:90px}
.total{margin-top:2px;font-size:clamp(12px,1.9vh,19px);font-weight:600;color:#4c665a}
.recap-actions{display:flex;gap:8px;margin-bottom:6px}
#mRecap{width:96vw;max-width:1300px}
#mRecap .mh{font-size:clamp(18px,2.4vw,30px)}
#recap{max-height:80vh;columns:2 420px;column-gap:28px}
#recap section{break-inside:avoid;margin-bottom:18px}
#recap h3{font-size:clamp(17px,2vw,26px);color:var(--g);border-bottom:3px solid var(--gold);padding-bottom:4px;margin-bottom:4px}
#recap section div{display:flex;gap:14px;align-items:baseline;padding:7px 0;border-bottom:1px solid #e6ece9;font-size:clamp(15px,1.6vw,22px)}
#recap b{min-width:4.8em;color:var(--gd)}
#recap small{display:block;font-size:.7em;color:#6b7a72}
@endverbatim
</style>
