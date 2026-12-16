// Introducción animada: se muestra sola la primera vez y se repite con "¿Cómo funciona?".
(() => {
  const intro = document.querySelector('#intro')
  if (!intro?.showModal) return
  const scenes = [...intro.querySelectorAll('.intro-scene')]
  const bars = [...intro.querySelectorAll('.intro-bars b')]
  const pause = intro.querySelector('[data-intro="pause"]')
  const next = intro.querySelector('[data-intro="next"]')
  const still = matchMedia('(prefers-reduced-motion: reduce)').matches
  const LENGTH = 5000
  let index = 0, elapsed = 0, last = 0, frame = 0, paused = false

  function draw() {
    bars.forEach((bar, i) => bar.style.transform = `scaleX(${i < index || (still && i === index) ? 1 : i === index ? elapsed / LENGTH : 0})`)
  }
  function setPaused(value) {
    paused = value
    intro.classList.toggle('paused', paused)
    pause.textContent = paused ? '▶ Seguir' : 'Ⅱ Pausar'
  }
  function show(i) {
    index = i
    elapsed = 0
    scenes.forEach((scene, n) => scene.classList.toggle('on', n === i))
    next.textContent = i === scenes.length - 1 ? '¡Empezar!' : 'Siguiente →'
    draw()
  }
  function tick(now) {
    if (!paused) elapsed = Math.min(LENGTH, elapsed + Math.min(100, now - last))
    last = now
    draw()
    if (elapsed >= LENGTH && index < scenes.length - 1) show(index + 1)
    frame = requestAnimationFrame(tick)
  }
  function open() {
    show(0)
    setPaused(false)
    pause.hidden = still
    intro.showModal()
    next.focus()
    cancelAnimationFrame(frame)
    last = performance.now()
    if (!still) frame = requestAnimationFrame(tick)
  }

  intro.addEventListener('close', () => {
    cancelAnimationFrame(frame)
    try { localStorage.setItem('tanda-intro', '1') } catch {}
  })
  intro.querySelector('[data-intro="close"]').onclick = () => intro.close()
  intro.querySelector('[data-intro="prev"]').onclick = () => show(Math.max(0, index - 1))
  pause.onclick = () => setPaused(!paused)
  next.onclick = () => index < scenes.length - 1 ? show(index + 1) : intro.close()

  addEventListener('click', e => { if (e.target.closest('#replay')) open() })
  let seen = false
  try { seen = localStorage.getItem('tanda-intro') === '1' } catch {}
  if (!seen) open()
})()
