<template>
  <SiteHeader />
  <main :class="{ 'with-header': route.path !== '/' }">
    <router-view />
  </main>
</template>

<script setup>
import { useRoute } from 'vue-router'
import SiteHeader from './components/SiteHeader.vue'
const route = useRoute()
</script>

<style>
/* Tambahkan offset hanya ketika bukan halaman home */
.with-header {
  padding-top: var(--header-h);
}

/* Bonus: perbaiki anchor/scroll ke elemen ber-ID supaya tak ketutup header */
.with-header [id] {
  scroll-margin-top: var(--header-h);
}
</style>
