<script setup>
import { computed, ref, onBeforeUnmount } from 'vue'

const props = defineProps({ categories: Array, value: [String, Number] })
const emit = defineEmits(['select'])
const trigger = ref(null)
const menu = ref(null)
const input = ref(null)
const query = ref('')
const open = ref(false)
const all = { id: '', name: 'Todas las categorías' }
const options = computed(() => [all, ...props.categories])
const selected = computed(() => options.value.find(c => String(c.id) === String(props.value)) || all)
const fold = text => text.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim()
const matches = computed(() => options.value.filter(c => fold(c.name).includes(fold(query.value))))
import { icons } from '../categoryIcons'
function position() {
  const box = trigger.value.getBoundingClientRect()
  menu.value.style.setProperty('--edge', Math.max(14, innerWidth-box.right)+'px')
  menu.value.style.setProperty('--below', Math.min(box.bottom+10, Math.max(12,innerHeight-365))+'px')
}
function toggle(event) {
  open.value = event.newState === 'open'
  if (open.value) {
    position()
    window.addEventListener('resize',position)
    if (innerWidth>680) input.value.focus({preventScroll:true})
  } else {
    query.value = ''
    window.removeEventListener('resize',position)
  }
}
onBeforeUnmount(() => window.removeEventListener('resize',position))
function choose(item) {
  if (!item) return
  menu.value.hidePopover()
  trigger.value.focus({preventScroll:true})
  emit('select',item.id)
}
function move(event) {
  const keys = ['ArrowDown','ArrowUp','ArrowRight','ArrowLeft']
  if (!keys.includes(event.key)) return
  const buttons = Array.from(menu.value.querySelectorAll('.choice'))
  const i = buttons.indexOf(event.target)
  if (!buttons.length || (i<0 && keys.indexOf(event.key)>1)) return
  event.preventDefault()
  const cols = buttons[1]?.offsetTop === buttons[0].offsetTop ? 2 : 1
  const next = i<0 ? (event.key==='ArrowUp' ? buttons.length-1 : 0) : i+[cols,-cols,1,-1][keys.indexOf(event.key)]
  if (next<0) input.value.focus()
  else buttons[Math.min(next,buttons.length-1)].focus()
}
</script>

<template>
  <button ref="trigger" type="button" class="category-toggle" :class="{filtered:selected.id}" popovertarget="category-menu"
    aria-haspopup="dialog" :aria-expanded="open" @click="position" @keydown.down.prevent="position(); menu.showPopover()">
    <svg viewBox="0 0 24 24" aria-hidden="true"><path :d="icons[selected.name] || icons[all.name]"/></svg>
    <span>{{ selected.name }}</span>
    <svg class="arrow" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
  </button>
  <div id="category-menu" ref="menu" popover="auto" role="dialog" aria-label="Elegir categoría" @toggle="toggle" @keydown="move">
    <div class="picker-title">Elige una categoría
      <button class="dismiss" type="button" popovertarget="category-menu" popovertargetaction="hide" aria-label="Cerrar categorías"><ArropaIcon name="close" /></button>
    </div>
    <div class="finder">
      <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10" cy="10" r="7"/><path d="M15 15l6 6"/></svg>
      <input ref="input" v-model="query" type="search" placeholder="Buscar categoría" aria-label="Buscar categoría" autocomplete="off"
        @keydown.enter.prevent="choose(matches[0])">
    </div>
    <div class="choice-list">
      <button v-for="c in matches" :key="c.id" class="choice" type="button" :aria-pressed="c.id===selected.id" @click="choose(c)">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path :d="icons[c.name] || icons[all.name]"/></svg>
        {{ c.name }}
        <svg v-if="c.id===selected.id" class="check" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 12l5 5L20 6"/></svg>
      </button>
      <p v-if="!matches.length" role="status">Sin coincidencias. Prueba con otra palabra.</p>
    </div>
  </div>
</template>

<style scoped>
.category-toggle,#category-menu button{display:flex;align-items:center;gap:10px;color:var(--ink);background:white;box-shadow:none;translate:none;text-align:left;line-height:1.25;font-weight:600;border-radius:13px}
button.category-toggle{width:285px;max-width:100%;padding:14px 15px;min-height:52px;border:1.5px solid #b4c8d7}
.category-toggle:hover,.category-toggle[aria-expanded=true],.category-toggle.filtered{border-color:var(--teal);background:#edfcf9}
svg{width:20px;height:20px;flex:none;fill:none;stroke:var(--teal);stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
.arrow,.check{margin-left:auto}
.arrow{transition:transform .22s}
[aria-expanded=true] .arrow{transform:rotate(180deg)}
#category-menu{position:fixed;inset:var(--below,15vh) var(--edge,16px) auto auto;margin:0;width:min(556px,95vw);max-height:calc(100dvh - var(--below,15vh) - 16px);overflow:hidden;background:white;color:var(--ink);border:1px solid #d8e4ea;border-radius:22px;box-shadow:0 20px 65px #10294a38,0 3px 9px #10294a12;padding:18px;transform-origin:top right}
#category-menu:popover-open{display:flex;flex-direction:column;gap:12px}
.picker-title{display:flex;align-items:center;justify-content:space-between;font-size:20px;font-weight:800;letter-spacing:-.6px}
#category-menu .dismiss{justify-content:center;background:#eef4f8;border:none;width:34px;height:34px;font-size:23px;padding:0;border-radius:50%}
.finder{position:relative}
.finder svg{position:absolute;top:50%;left:14px;transform:translateY(-50%)}
.finder input{padding:11px 12px 11px 44px;margin:0;font-size:16px}
.finder input:focus{outline:none}
.choice-list{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:5px;overflow-y:auto;overscroll-behavior:contain;padding:3px}
#category-menu .choice{font-size:14px;min-height:46px;padding:9px 10px;border:1px solid transparent;transition:background .16s}
#category-menu .choice:hover,#category-menu .dismiss:hover{background:#edf5f8}
#category-menu .choice[aria-pressed=true]{background:#dbf7f2;border-color:#6cd4c7;color:#075e63}
.choice-list p{grid-column:1/-1;margin:10px}
@media(max-width:680px){
button.category-toggle{width:100%;font-size:14px}
#category-menu{inset:auto 0 0;width:100%;max-width:100%;max-height:85dvh;border-radius:22px 22px 0 0;padding-bottom:max(18px,env(safe-area-inset-bottom));transform-origin:bottom}
#category-menu::backdrop{background:#10294a66;backdrop-filter:blur(3px)}
.choice-list{grid-template-columns:1fr}
:global(body:has(#category-menu:popover-open)){overflow:hidden}
}
@media(prefers-reduced-motion:no-preference){
#category-menu:popover-open{animation:picker-in .2s ease-out}
@keyframes picker-in{from{opacity:0;transform:translateY(10px) scale(.975)}}
}
</style>