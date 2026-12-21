<script setup lang="ts">
import { useI18n } from 'vue-i18n'
import { appConfig } from '@/lib/config'

defineProps<{ domain: string }>()

const { t } = useI18n()
const isBrasil = appConfig.brasilEnabled
</script>

<template>
  <footer
    class="mx-auto flex w-full max-w-[75rem] flex-wrap items-center justify-between gap-x-6 gap-y-3 px-6 pt-8 pb-10 text-small text-mute"
  >
    <span>{{ domain }}<span v-if="appConfig.onlineEnabled"> · {{ appConfig.onlineUsers }} usuários online</span></span>
    <nav :aria-label="t('webui.landing.footer_links')" class="flex flex-wrap gap-x-6 gap-y-2">
      <a href="/about">{{ t('web.navmenu.about') }}</a>
      <a href="/site/help">{{ t('web.navmenu.help') }}</a>
      <a v-if="isBrasil" href="/donate">Apoie</a>
      <a v-if="isBrasil" href="/app">App</a>
      <RouterLink :to="{ name: 'terms' }">{{ t('web.navmenu.terms') }}</RouterLink>
      <RouterLink :to="{ name: 'privacy' }">{{ t('web.navmenu.privacy') }}</RouterLink>
      <a href="/site/language">{{ t('web.navmenu.language') }}</a>
    </nav>
  </footer>
</template>
