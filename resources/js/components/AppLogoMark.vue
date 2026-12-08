<script setup lang="ts">
/** Marca de la app: etiqueta QR con los cuatro tonos pastel (= favicon). */
</script>

<template>
    <svg viewBox="0 0 64 64" fill="none" aria-hidden="true">
        <defs>
            <linearGradient
                id="app-mark-bg"
                x1="0"
                y1="0"
                x2="64"
                y2="64"
                gradientUnits="userSpaceOnUse"
            >
                <stop stop-color="#3b7bf6" />
                <stop offset="1" stop-color="#1f56d6" />
            </linearGradient>
        </defs>
        <rect width="64" height="64" rx="16" fill="url(#app-mark-bg)" />
        <rect x="9" y="9" width="46" height="46" rx="11" fill="#fff" />
        <g fill="#132a45">
            <rect x="15" y="15" width="14" height="14" rx="4" />
            <rect x="35" y="15" width="14" height="14" rx="4" />
            <rect x="15" y="35" width="14" height="14" rx="4" />
        </g>
        <g fill="#7ec3f0">
            <rect x="19.5" y="19.5" width="5" height="5" rx="1.5" />
            <rect x="39.5" y="19.5" width="5" height="5" rx="1.5" />
            <rect x="19.5" y="39.5" width="5" height="5" rx="1.5" />
        </g>
        <rect x="35" y="35" width="6" height="6" rx="2" fill="#34c38f" />
        <rect x="43" y="35" width="6" height="6" rx="2" fill="#f5b83d" />
        <rect x="35" y="43" width="6" height="6" rx="2" fill="#a78bfa" />
        <rect x="43" y="43" width="6" height="6" rx="2" fill="#f27aa5" />
    </svg>
</template>
