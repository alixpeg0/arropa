<script setup>
import { useForm } from '@inertiajs/vue3'
const today = new Date().toLocaleDateString('en-CA')
const form = useForm({ type: 'finanzas', from: today.slice(0, 4) + '-01-01', to: today })
</script>
<template>
  <section><h2>Reportes tipo ISO</h2>
    <p>Cada emisión queda con folio y no cambia después. Se imprime o guarda como PDF.</p>
    <form class="row" @submit.prevent="form.post('/admin/reportes')">
      <label>Reporte<select v-model="form.type"><option value="finanzas">Transacciones</option><option value="campanas">Campañas</option><option value="tandas">Tandas</option></select></label>
      <label>Desde<input v-model="form.from" type="date" required></label>
      <label>Hasta<input v-model="form.to" type="date" :min="form.from" required></label>
      <button style="width:auto">Emitir reporte</button>
    </form>
  </section>
</template>
