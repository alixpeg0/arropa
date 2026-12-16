<template>
  <div class="support-mark" aria-hidden="true">
    <svg class="orbit" viewBox="0 0 360 300" fill="none">
      <defs>
        <radialGradient id="glow"><stop stop-color="#8bfff1" stop-opacity=".28"/><stop offset="1" stop-color="#8bfff1" stop-opacity="0"/></radialGradient>
        <linearGradient id="medal" x2=".7" y2="1"><stop stop-color="#224766"/><stop offset="1" stop-color="#0c2547"/></linearGradient>
      </defs>
      <circle cx="180" cy="150" r="147" fill="url(#glow)"/>
      <g stroke="#a9f9ee">
        <circle cx="180" cy="150" r="100" opacity=".24"/>
        <circle cx="180" cy="150" r="133" stroke-dasharray="4 7" opacity=".58"/>
        <circle cx="180" cy="150" r="78" fill="url(#medal)" stroke-width="2"/>
      </g>
      <g stroke-width="15" stroke-linecap="round">
        <path d="M180 192Q133 159 133 134C133 102 169 100 180 124" stroke="#61dfcb"/>
        <path d="M180 124C191 100 227 102 227 134Q227 159 180 192" stroke="#ff9067"/>
      </g>
      <circle cx="180" cy="150" r="12" fill="#ffcb67"/>
      <g fill="#ffcf71"><path d="M108 45q2 12 12 12-10 1-12 12-1-11-12-12 11 0 12-12M282 205q2 12 12 12-10 1-12 12-1-11-12-12 11 0 12-12"/>
      <circle cx="59" cy="205" r="5"/><circle cx="312" cy="133" r="5"/></g>
      <g fill="#9eede1"><circle cx="212" cy="21" r="5"/><circle cx="139" cy="277" r="5"/></g>
    </svg>
    <span><ArropaIcon name="cap"/></span>
    <span><ArropaIcon name="group"/></span>
    <span><ArropaIcon name="wallet"/></span>
  </div>
</template>
<style scoped>
.support-mark{display:none}
@media(min-width:960px){
.support-mark{position:absolute;display:block;right:3%;top:50%;transform:translateY(-50%);width:36%;aspect-ratio:6/5;pointer-events:none}
.support-mark .orbit{width:100%;height:100%;margin:0}
.support-mark span{position:absolute;display:grid;place-items:center;width:17%;aspect-ratio:1;background:white;color:#113657;box-shadow:0 10px 16px #04172c35;border-radius:32%;transform:translate(-50%,-50%)}
.support-mark span .ar-icon{width:55%;height:55%;margin:0}
.support-mark span:nth-of-type(1){top:39%;left:14%;background:#a2efe4}
.support-mark span:nth-of-type(2){top:20%;left:77%;background:#ffcf78}
.support-mark span:nth-of-type(3){top:89%;left:68%}
}
</style>