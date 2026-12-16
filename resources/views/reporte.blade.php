<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>{{ $issue->folio }} · Arropa</title>
<style>
@page{size:letter;margin:14mm 12mm 18mm;@bottom-left{content:"{{ $issue->folio }}";font:9px Arial}@bottom-right{content:"Página " counter(page) " de " counter(pages);font:9px Arial}}
body{font:12px/1.45 Arial,sans-serif;color:#111;max-width:980px;margin:20px auto;padding:0 14px}
table{width:100%;border-collapse:collapse;margin:8px 0 16px}td,th{border:1px solid #555;padding:5px 7px;text-align:left;vertical-align:top}
th{background:#e8eef5}thead{display:table-header-group}tr{break-inside:avoid}h2{font-size:13px;margin:18px 0 4px;text-transform:uppercase}
.head td{text-align:center;vertical-align:middle}.head .logo{font:900 20px Arial;color:#10294a;width:22%}.head .t{font-weight:bold;font-size:15px}
.meta{font-size:10px;text-align:left!important;width:26%}.sign td{height:64px;text-align:center;vertical-align:bottom;width:33%}
.scroll{overflow-x:auto}@media print{.no-print{display:none}body{margin:0;padding:0;max-width:none}}
</style></head><body>
<p class="no-print"><a href="/admin">← Administración</a> &nbsp; <button onclick="print()">Imprimir o guardar como PDF</button></p>
<table class="head"><tr><td class="logo" rowspan="2">Arropa</td><td>Sistema de gestión · Información documentada</td>
<td class="meta" rowspan="2"><b>Código:</b> {{ $r['code'] }}<br><b>Revisión:</b> 00<br><b>Folio:</b> {{ $issue->folio }}<br><b>Emisión:</b> {{ $issue->created_at->format('Y-m-d H:i') }}</td></tr>
<tr><td class="t">{{ $r['title'] }}</td></tr></table>
<h2>1. Objetivo</h2><p>{{ $r['objective'] }}</p>
<h2>2. Alcance y periodo</h2><p>{{ $r['scope'] }}<br>Periodo: {{ $issue->from_date->format('Y-m-d') }} a {{ $issue->to_date->format('Y-m-d') }}.</p>
<h2>3. Indicadores</h2>
<table><tr><th>Indicador</th><th>Resultado</th></tr>@foreach($r['indicators'] as [$name, $value])<tr><td>{{ $name }}</td><td>{{ $value }}</td></tr>@endforeach</table>
<h2>4. Registros</h2>
<div class="scroll"><table><thead><tr>@foreach($r['columns'] as $column)<th>{{ $column }}</th>@endforeach</tr></thead>
<tbody>@forelse($r['rows'] as $row)<tr>@foreach($row as $cell)<td>{{ $cell }}</td>@endforeach</tr>@empty<tr><td colspan="{{ count($r['columns']) }}">Sin registros en el periodo.</td></tr>@endforelse</tbody></table></div>
<h2>5. Observaciones y acciones</h2><table><tr><th>Hallazgo</th><th>Acción</th><th>Responsable</th><th>Fecha compromiso</th></tr><tr><td style="height:46px"></td><td></td><td></td><td></td></tr></table>
<h2>6. Control de cambios</h2><table><tr><th>Revisión</th><th>Fecha</th><th>Descripción</th></tr><tr><td>00</td><td>{{ $issue->created_at->format('Y-m-d') }}</td><td>Emisión inicial del registro.</td></tr></table>
<table class="sign"><tr><th>Elaboró</th><th>Revisó</th><th>Aprobó</th></tr><tr><td>{{ $r['author'] }}</td><td>Nombre y firma</td><td>Nombre y firma</td></tr></table>
<p style="font-size:9px">Huella de integridad (SHA-256): {{ $issue->checksum }}. Formato estructurado conforme a prácticas de control documental ISO 9001; no constituye una certificación. Contiene datos personales minimizados (iniciales).</p>
</body></html>
