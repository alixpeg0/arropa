<dialog id="intro" aria-labelledby="intro-title">
<div class="intro-bars" aria-hidden="true"><i><b></b></i><i><b></b></i><i><b></b></i><i><b></b></i></div>
<button type="button" class="intro-skip" data-intro="close">Saltar ✕</button>
<h2 id="intro-title" class="sr">Cómo funciona Arropa</h2>

<div class="intro-scene">
<svg viewBox="0 0 400 240" aria-hidden="true">
<g class="pop" style="--d:0s"><rect x="90" y="40" width="220" height="170" rx="16" fill="#fffaf0" stroke="#14333a" stroke-width="4"/><path d="M90 78h220" stroke="#14333a" stroke-width="4"/><circle cx="112" cy="59" r="6" fill="#e8603c"/><circle cx="132" cy="59" r="6" fill="#ffb545"/></g>
<g class="pop" style="--d:.35s"><path d="M140 96c-18 0-30 13-30 29 0 22 30 47 30 47s30-25 30-47c0-16-12-29-30-29z" fill="#e8603c" stroke="#14333a" stroke-width="3"/><circle cx="140" cy="124" r="11" fill="#fffaf0"/></g>
<g class="pop" style="--d:.7s" fill="#8fcbb8"><rect x="188" y="102" width="98" height="14" rx="7"/><rect x="188" y="128" width="76" height="14" rx="7"/></g>
<g class="pop" style="--d:1.05s"><rect x="188" y="160" width="98" height="30" rx="15" fill="#0f5c5a"/><text x="237" y="181" text-anchor="middle" fill="#fff" font-size="16" font-weight="800">$24,000</text></g>
</svg>
<small>PASO 1 DE 4</small><h3>Publica tu necesidad</h3>
<p>Renta, comida, salud, estudios o viaje: di cuánto necesitas y para cuándo.</p>
</div>

<div class="intro-scene">
<svg viewBox="0 0 400 240" aria-hidden="true">
<path class="dash" d="M200 130L70 60M200 130L330 60M200 130L70 195M200 130L330 195" stroke="#fffaf0" stroke-width="4" stroke-dasharray="4 10" stroke-linecap="round" fill="none"/>
<g class="pop" style="--d:0s"><circle cx="200" cy="130" r="46" fill="#ffb545" stroke="#14333a" stroke-width="4"/><path d="M194 127l-9 9a10 10 0 0 0 14 14l9-9m-16-22 9-9a10 10 0 0 1 14 14l-9 9m-15 6 18-18" fill="none" stroke="#10294a" stroke-width="5" stroke-linecap="round"/></g>
@foreach([[70,60,'#e8603c'],[330,60,'#8fcbb8'],[70,195,'#fffaf0'],[330,195,'#f7c6b0']] as $i => [$x,$y,$color])
<g class="pop" style="--d:{{ .4 + $i * .35 }}s" stroke="#14333a" stroke-width="3"><circle cx="{{$x}}" cy="{{$y}}" r="32" fill="{{$color}}"/><circle cx="{{$x}}" cy="{{$y - 8}}" r="10" fill="#fff"/><path fill="#fff" d="M{{$x - 18}} {{$y + 22}}q18-30 36 0z"/></g>
@endforeach
</svg>
<small>PASO 2 DE 4</small><h3>Comparte el enlace</h3>
<p>Quien quiera ayudar ve para qué es y cuánto falta.</p>
</div>

<div class="intro-scene">
<svg viewBox="0 0 400 240" aria-hidden="true">
<g class="pop" style="--d:0s"><rect x="62" y="26" width="112" height="200" rx="18" fill="#14333a"/><rect x="72" y="42" width="92" height="168" rx="8" fill="#fffaf0"/>
<g fill="#14333a"><path d="M86 86h24v24H86zM126 86h24v24h-24zM86 126h24v24H86zM116 116h10v10h-10zM130 130h9v9h-9zM142 142h8v8h-8zM118 142h9v8h-9z"/></g>
<text x="118" y="72" text-anchor="middle" font-size="17" font-weight="900" fill="#14333a">CoDi</text></g>
@foreach([0,1,2] as $i)
<g class="fly" style="--d:{{ $i * .6 }}s"><circle cx="190" cy="{{ 100 + $i * 14 }}" r="20" fill="#ffb545" stroke="#14333a" stroke-width="3"/><text x="190" y="{{ 107 + $i * 14 }}" text-anchor="middle" font-size="20" font-weight="900" fill="#14333a">$</text></g>
@endforeach
<g class="pop" style="--d:.3s" stroke="#14333a" stroke-width="4"><path fill="none" d="M292 128v-20h44v20"/><rect x="262" y="126" width="104" height="80" rx="12" fill="#c98a4b"/><path d="M286 126v80M342 126v80"/></g>
</svg>
<small>PASO 3 DE 4</small><h3>Recibe apoyo</h3>
<p>Con un QR o una notificación CoDi generados por Pey.</p>
</div>

<div class="intro-scene">
<svg viewBox="0 0 400 240" aria-hidden="true">
<rect x="50" y="190" width="300" height="24" rx="12" fill="#fffaf040"/><rect class="fill" x="50" y="190" width="300" height="24" rx="12" fill="#ffb545"/>
<g class="pop" style="--d:.2s"><path d="M70 150L150 80l52 44 48-36 90 62z" fill="#8fcbb8"/><path d="M70 150q70-30 140-8t130 8v20H70z" fill="#e8603c"/></g>
<g class="soar"><path d="M60 92l74-28-34 42-10-10z" fill="#fffaf0" stroke="#14333a" stroke-width="3" stroke-linejoin="round"/></g>
<g class="pop" style="--d:2.2s"><circle cx="320" cy="62" r="34" fill="#d5efe2" stroke="#14333a" stroke-width="4"/><path d="M303 62l12 13 23-25" fill="none" stroke="#0f5c5a" stroke-width="8" stroke-linecap="round" stroke-linejoin="round"/></g>
</svg>
<small>PASO 4 DE 4</small><h3>Todo confirmado por Pey</h3>
<p>Solo lo confirmado suma a la meta. Arropa no guarda el dinero.</p>
</div>

<div class="intro-controls">
<button type="button" class="light" data-intro="prev" aria-label="Escena anterior">←</button>
<button type="button" class="light" data-intro="pause">Ⅱ Pausar</button>
<button type="button" data-intro="next">Siguiente →</button>
</div>
</dialog>
