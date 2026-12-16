<style>
#boarding{position:fixed;inset:0;z-index:99999;display:grid;place-content:center;justify-items:center;background:radial-gradient(ellipse at 50% 43%,#15546a 0,#102f50 42%,#0b203e 84%);color:#fff;transition:opacity .28s ease-out,visibility .28s;animation:ar-timeout 0s 6s forwards}
#boarding[hidden],#ar-route[hidden]{display:none}
#boarding.done{opacity:0;visibility:hidden;pointer-events:none}
#boarding .ar-mark{width:clamp(142px,30vmin,212px);aspect-ratio:1;overflow:visible}
#boarding .ar-spin{transform-origin:100px 100px;animation:ar-orbit 3s linear infinite}
#boarding .ar-heart{transform-origin:100px 100px;animation:ar-beat 1.55s .54s ease-in-out infinite}
#boarding .ar-line{animation:ar-draw .72s cubic-bezier(.33,.05,.26,1) both;stroke-dasharray:1;stroke-dashoffset:0}
#boarding .ar-dot{transform-origin:100px 100px;animation:ar-arrive .46s .28s cubic-bezier(.2,.7,.25,1.45) both}
#boarding .ar-echo{transform-origin:100px 100px;animation:ar-ripple 1.55s .66s ease-out infinite;opacity:0}
#boarding b{font:900 clamp(40px,7vmin,54px)/1.1 system-ui,sans-serif;letter-spacing:-.055em;margin-top:4px;animation:ar-name .5s .15s both}
#boarding .ar-caption{font:500 15px/1.5 system-ui,sans-serif;color:#c0e6e7;letter-spacing:.04em;margin-top:16px;display:flex;align-items:center;gap:5px}
#boarding .ar-caption i{width:5px;height:5px;border-radius:50%;background:#61deca;animation:ar-wave .95s ease-in-out infinite}
#boarding .ar-caption i:nth-child(2){animation-delay:.12s;background:#ffc14d}
#boarding .ar-caption i:nth-child(3){animation-delay:.24s;background:#ff9067}
#ar-route{position:fixed;z-index:99998;inset:0 0 auto;height:4px;pointer-events:none;background:linear-gradient(90deg,transparent,#5fd0c5,#ffc14d,#ff8a5c,transparent) 0 0/55% 100% no-repeat;animation:ar-slide 1.1s ease-in-out infinite}
@keyframes ar-timeout{to{visibility:hidden;pointer-events:none}}
@keyframes ar-draw{from{stroke-dashoffset:1}to{stroke-dashoffset:0}}
@keyframes ar-arrive{from{transform:scale(0)}to{transform:scale(1)}}
@keyframes ar-orbit{to{transform:rotate(360deg)}}
@keyframes ar-beat{0%,42%,100%{transform:scale(1)}12%{transform:scale(1.11)}22%{transform:scale(.98)}31%{transform:scale(1.055)}}
@keyframes ar-ripple{0%{opacity:0;transform:scale(.84)}14%{opacity:.65}100%{opacity:0;transform:scale(1.65)}}
@keyframes ar-name{from{opacity:0;transform:translateY(10px)}to{opacity:1;transform:translateY(0)}}
@keyframes ar-wave{0%,65%,100%{transform:translateY(1px)}32%{transform:translateY(-5px)}}
@keyframes ar-slide{from{background-position:-125% 0}to{background-position:225% 0}}
@media(prefers-reduced-motion:reduce){
  #boarding,#boarding *,#ar-route{animation:none!important;transition:none}
  #ar-route{background-size:100% 100%}
}
</style>
<div id="boarding" role="status" hidden>
  <svg class="ar-mark" viewBox="0 0 200 200" aria-hidden="true">
    <circle cx="100" cy="100" r="85" fill="none" stroke="#96e9e1" stroke-opacity=".22" stroke-dasharray="2 6"/>
    <circle class="ar-echo" cx="100" cy="100" r="60" fill="none" stroke="#7be6d9"/>
    <g class="ar-spin">
      <path d="M26.4 57.5A85 85 0 0 1 100 15" stroke="#5fd0c5" stroke-width="3" fill="none" stroke-linecap="round"/>
      <circle cx="100" cy="15" r="6" fill="#5fd0c5"/>
      <circle cx="173.6" cy="142.5" r="5" fill="#ff9067"/>
      <circle cx="26.4" cy="142.5" r="4" fill="#ffc14d"/>
    </g>
    <circle cx="100" cy="100" r="65" fill="#10294a" stroke="#428092" stroke-width="1.5"/>
    <g class="ar-heart" stroke-width="16" stroke-linecap="round" fill="none">
      <path class="ar-line" pathLength="1" d="M100 137C76 121 60 106 60 87C60 72 70 64 81 64C90 64 97 70 100 78" stroke="#5fd0c5"/>
      <path class="ar-line" pathLength="1" d="M100 137C124 121 140 106 140 87C140 72 130 64 119 64C110 64 103 70 100 78" stroke="#ff8a5c"/>
      <circle class="ar-dot" cx="100" cy="100" r="12" fill="#ffc14d"/>
    </g>
  </svg>
  <b>arropa</b>
  <span class="ar-caption">Cargando<i></i><i></i><i></i></span>
</div>
<div id="ar-route" hidden aria-hidden="true"></div>
<script>
(() => {
  const loader = document.getElementById('boarding');
  const route = document.getElementById('ar-route');
  const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const start = performance.now();
  loader.hidden = false;
  let finished = false;
  let fallback;
  function finish() {
    if (finished) return;
    finished = true;
    clearTimeout(fallback);
    loader.classList.add('done');
    setTimeout(() => {
      loader.hidden = true;
      const intro = document.createElement('script');
      intro.src = '/intro.js';
      document.body.appendChild(intro);
    }, reduced ? 0 : 280);
  }
  document.addEventListener('DOMContentLoaded', () => {
    const images = Array.from(document.images).filter(img =>
      !img.complete && img.loading !== 'lazy' && img.getBoundingClientRect().top < innerHeight);
    const minimum = reduced ? 0 : Math.max(0, 1450 - (performance.now() - start));
    const delay = new Promise(resolve => setTimeout(resolve, minimum));
    Promise.allSettled([delay, ...images.map(img => img.decode())]).then(finish);
    fallback = setTimeout(finish, 2600);
  }, {once:true});
  const visits = new Set();
  let timer;
  document.addEventListener('inertia:start', ({detail}) => {
    if (detail.visit.prefetch) return;
    visits.add(detail.visit);
    if (visits.size === 1) timer = setTimeout(() => { route.hidden = false; }, 160);
  });
  document.addEventListener('inertia:finish', ({detail}) => {
    visits.delete(detail.visit);
    if (!visits.size) { clearTimeout(timer); route.hidden = true; }
  });
  window.addEventListener('pageshow', e => {
    if (e.persisted) { visits.clear(); clearTimeout(timer); route.hidden = true; finish(); }
  });
})();
</script>