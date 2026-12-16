<script setup>
import { computed } from 'vue'
import { Link, router, usePage } from '@inertiajs/vue3'
import Assistant from './Components/Assistant.vue'
const page = usePage()
const user = computed(() => page.props.auth)
const errors = computed(() => Object.values(page.props.errors ?? {}))
</script>
<template>
  <div class="topbar"><header>
    <Link href="/" class="brand"><img :src="'/icons/logo.svg'" alt="" width="40" height="40"> arropa</Link>
    <nav class="row">
      <Link href="/campanas">Explorar</Link>
      <button type="button" class="light" id="replay">▶ ¿Cómo funciona?</button>
      <template v-if="user">
        <Link href="/panel">Mi panel</Link><Link href="/tandas">Tandas</Link><Link href="/perfil">Perfil</Link>
        <Link v-if="user.roles.includes('admin')" href="/admin">Admin</Link>
        <button type="button" class="light" @click="router.post('/salir')">Salir</button>
      </template>
      <template v-else><Link href="/entrar">Entrar</Link><Link href="/registro" class="button">Crear cuenta</Link></template>
    </nav>
  </header></div>
  <main>
    <p v-if="errors.length" class="alert" role="alert">{{ errors[0] }}</p>
    <p v-if="page.props.flash?.ok" class="notice" role="status">{{ page.props.flash.ok }}</p>
    <slot />
  </main>
  <footer>Arropa · Cobros CoDi con Pey. No garantiza ganancias ni rendimientos. Una aportación cuenta solo cuando Pey confirma el pago.</footer>
  <Assistant />
</template>
