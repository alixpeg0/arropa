<script setup>
import { Head, useForm, Link } from '@inertiajs/vue3'
const form = useForm({ email: '', password: '' })
</script>
<template>
  <Head title="Entrar" />
  <section class="single">
    <h2>Iniciar sesión</h2>
    <form @submit.prevent="form.post('/entrar', { onFinish: () => form.reset('password') })">
      <label>Correo<input v-model="form.email" type="email" autocomplete="username" required></label>
      <label>Contraseña<input v-model="form.password" type="password" autocomplete="current-password" required></label>
      <button :disabled="form.processing">Entrar</button>
    </form>
    <p>¿No tienes cuenta? <Link href="/registro">Regístrate</Link></p>
  </section>
</template>
