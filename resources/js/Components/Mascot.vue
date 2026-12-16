<template>
  <!-- "Arro", la mascota: el corazón del logotipo con cara y brazos. -->
  <svg class="mascot" viewBox="0 0 100 100" aria-hidden="true">
    <ellipse class="m-shadow" cx="50" cy="94" rx="24" ry="4" fill="#10294a33" />
    <g class="m-body">
      <path class="m-arm left" d="M24 54Q8 52 9 38" fill="none" stroke="#10294a" stroke-width="6" stroke-linecap="round" />
      <path class="m-arm right" d="M76 54Q92 52 91 38" fill="none" stroke="#10294a" stroke-width="6" stroke-linecap="round" />
      <path d="M50 86C26 72 16 58 16 42C16 30 25 22 35 22C42 22 47 26 50 33C53 26 58 22 65 22C75 22 84 30 84 42C84 58 74 72 50 86Z" fill="#ff8a5c" stroke="#10294a" stroke-width="4" stroke-linejoin="round" />
      <g class="m-eyes" fill="#10294a"><circle cx="39" cy="46" r="5" /><circle cx="61" cy="46" r="5" /></g>
      <g fill="#fff"><circle cx="41" cy="44" r="1.6" /><circle cx="63" cy="44" r="1.6" /></g>
      <path class="m-mouth" d="M40 58Q50 70 60 58Z" fill="#10294a" />
      <g fill="#ffc14d"><circle cx="31" cy="56" r="4" /><circle cx="69" cy="56" r="4" /></g>
    </g>
  </svg>
</template>
