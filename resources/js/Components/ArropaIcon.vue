<script setup>
defineProps({ name: {type:String, required:true} })
const paths = {
  compass:'M21.5 12a9.5 9.5 0 1 1-19 0 9.5 9.5 0 1 1 19 0ZM16 8l-2.2 5.8L8 16l2.2-5.8Z',
  play:'M21.5 12a9.5 9.5 0 1 1-19 0 9.5 9.5 0 1 1 19 0ZM10 8.5l5.5 3.5-5.5 3.5Z',
  enter:'M14 3h5a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-5M3 12h12m-5-5 5 5-5 5',
  join:'M13 7a4 4 0 1 1-8 0 4 4 0 1 1 8 0ZM2 21v-1a6 6 0 0 1 6-6h2a6 6 0 0 1 6 6v1m3-14v6m-3-3h6',
  create:'M13 4H6a3 3 0 0 0-3 3v11a3 3 0 0 0 3 3h11a3 3 0 0 0 3-3v-7M9 15l1-4L18 3a2.12 2.12 0 0 1 3 3l-8 8Z',
  heart:'M12 20.5C9 18 2.5 13.6 2.5 8.6A5.1 5.1 0 0 1 12 6a5.1 5.1 0 0 1 9.5 2.6C21.5 13.6 15 18 12 20.5Z',
  group:'M12 8a3.7 3.7 0 1 1-7.4 0A3.7 3.7 0 1 1 12 8ZM2 20a6.3 5.4 0 0 1 12.6 0M16 4.5a3.6 3.6 0 0 1 0 7M17 15a5 5 0 0 1 5 5',
  bolt:'M14 2 4 14h7l-1 8 10-12h-7Z',
  close:'M6 6l12 12M18 6 6 18',
  qr:'M3 3h6v6H3ZM15 3h6v6h-6ZM3 15h6v6H3ZM14 14h3v3h-3zM21 14v2m0 4v1h-3m-4 0h.1',
  download:'M12 3v12m-5-5 5 5 5-5M3 16v3a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-3',
  bell:'M5 10a7 7 0 0 1 14 0v3l2 4H3l2-4ZM10 21q2 1.5 4 0M12 2v1',
  file:'M5 3h9l5 5v13H5ZM13 3v6h6M9 13h6m-6 4h4',
  camera:'M3 7h4l2-3h6l2 3h4v13H3ZM16 13a4 4 0 1 1-8 0 4 4 0 1 1 8 0Z',
  chat:'M21 11.5a9 9 0 0 1-12.7 8.2L3 21l1.3-5.3A9 9 0 1 1 21 11.5ZM8 12h.1m3.9 0h.1m3.9 0h.1',
  right:'M4 12h16m-6-6 6 6-6 6',
  left:'M20 12H4m6-6-6 6 6 6',
  down:'M12 4v16m-6-6 6 6 6-6',
  wallet:'M20 9V7H5a2 2 0 1 1 0-4h13v4M3 5v13a3 3 0 0 0 3 3h14v-5m1-5h-5a2.5 2.5 0 0 0 0 5h5z',
  cap:'M2 9l10-5 10 5-10 5ZM6 11v6q6 4 12 0v-6m4-2v7',
  flag:'M5 22V4q3-3 7-1t8 0v11q-4 2-8 0t-7 1',
  grid:'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z',
  profile:'M16 7a4 4 0 1 1-8 0 4 4 0 1 1 8 0ZM4 21a8 7 0 0 1 16 0',
  shield:'M12 2 3 6v5q0 7 9 11 9-4 9-11V6ZM8 12l3 3 5-6'
}
</script>
<template>
  <svg v-if="paths[name]" class="ar-icon" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round">
    <path :d="paths[name]" />
  </svg>
  <svg v-else class="ar-icon ar-feature" viewBox="0 0 48 48" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
    <g v-if="name==='bank'">
      <rect x="5" y="4" width="24" height="40" rx="5" fill="white"/>
      <path d="M14 9h6m-5 30h4"/>
      <path fill="#79ddd0" d="m15 22 14-8 14 8v2H15Z"/>
      <path d="M19 25v9m7-9v9m6-9v9m7-9v9M16 35h26"/>
    </g>
    <g v-else-if="name==='scan'">
      <path d="M5 15V8q0-3 3-3h7m18 0h7q3 0 3 3v7M5 33v7q0 3 3 3h7m18 0h7q3 0 3-3v-7"/>
      <path d="M12 12h8v8h-8zM28 12h8v8h-8zM12 28h8v8h-8z" fill="white"/>
      <path d="M28 28h4v4h4m-8 4h.5m7.5-8h.1"/>
      <path stroke="#009e91" stroke-width="3" d="M5 24h38"/>
    </g>
    <g v-else-if="name==='lock'">
      <path d="M13 21V15a11 11 0 0 1 22 0v6"/>
      <rect x="7" y="18" width="34" height="25" rx="6" fill="#79ddd0"/>
      <circle cx="24" cy="29" r="3.4" fill="white"/><path d="M24 33v3"/>
    </g>
    <g v-else-if="name==='verified'">
      <path fill="#79ddd0" d="M24 4c6 0 5 4 11 5 4 1 4 6 6 9 4 5 3 8 0 12-2 4-1 8-7 9-5 1-5 5-10 5s-6-4-11-5c-5-1-5-6-7-9-3-4-3-8 0-12 2-3 2-8 7-9 5-1 6-5 11-5Z"/>
      <path d="m15 24 6 6 12-13" stroke-width="3.4"/>
    </g>
    <g v-else-if="name==='receipt'">
      <path fill="white" d="M10 5h28v38l-7-4-7 4-7-4-7 4Z"/>
      <path d="M17 14h14m-14 7h8m-8 7h6"/>
      <circle cx="35" cy="31" r="9" fill="#ffca68"/><path d="m31 31 3 3 5-6"/>
    </g>
  </svg>
</template>