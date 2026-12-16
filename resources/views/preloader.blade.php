<style>
#boarding{position:fixed;inset:0;z-index:99999;display:grid;place-content:center;text-align:center;background:#103f43;color:#fffaf0;transition:opacity .28s,visibility .28s;pointer-events:none;animation:boarding-limit 0s 6s forwards}
#boarding.done{opacity:0;visibility:hidden}
#boarding b{font:900 30px/1.2 system-ui;letter-spacing:-1px}
#boarding i{font:italic 32px Georgia;color:#ffc17d}
#boarding span{font:500 14px system-ui;color:#bfe7df;margin-top:12px}
#boarding svg{width:224px;margin:0 auto 12px}
#boarding g{animation:boarding-flight 1.6s ease-in-out infinite}
@keyframes boarding-flight{0%{transform:translate(-91px,25px) rotate(-26deg);opacity:0}20%,80%{opacity:1}50%{transform:translate(0,0)}100%{transform:translate(91px,25px) rotate(26deg);opacity:0}}
#boarding g{transform-origin:112px 24px}
@keyframes boarding-limit{to{visibility:hidden}}
@media(prefers-reduced-motion:reduce){#boarding{transition:none}#boarding g{animation:none}}
</style>
<div id="boarding" role="status" hidden style="display:none">
<img src="/icons/logo.svg" alt="" width="112" height="112" style="margin:0 auto 12px">
<b>arropa</b><span>Cargando…</span>
</div>
<script>
(() => {
  const loader = document.getElementById('boarding');
  const hide = () => loader.classList.add('done');
  const intro = new Promise(resolve => setTimeout(resolve, matchMedia('(prefers-reduced-motion: reduce)').matches ? 0 : 480));
  loader.hidden = false;
  loader.style.removeProperty('display');
  window.addEventListener('pageshow', e => { if (e.persisted) hide(); });
  document.addEventListener('DOMContentLoaded', () => {
    const images = Array.from(document.images).filter(img =>
      !img.complete && img.loading !== 'lazy' && img.getBoundingClientRect().top < innerHeight);
    Promise.allSettled([intro, ...images.map(img => img.decode())]).then(hide);
    setTimeout(hide, 1800);
  }, {once:true});
  setTimeout(hide, 4000);
})();
</script>