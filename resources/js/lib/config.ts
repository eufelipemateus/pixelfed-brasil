const el = document.getElementById('app')

function brasilAbout(): Record<string, string> | null {
  try {
    return el?.dataset.brasilAbout ? JSON.parse(el.dataset.brasilAbout) as Record<string, string> : null
  } catch {
    return null
  }
}

export const appConfig = {
  base: el?.dataset.base || '/',
  name: el?.dataset.name || 'Pixelfed',
  domain: el?.dataset.domain || window.location.host,
  brasilAbout: brasilAbout(),
  onlineUsers: Number(el?.dataset.onlineUsers ?? 0) || 0,
  onlineEnabled: el?.dataset.onlineEnabled === '1',
  guest: el?.dataset.guest === '1',
  landing: el?.dataset.landing || 'gallery',
  welcome: el?.dataset.welcome === '1',
  remoteKits: el?.dataset.remoteKits === '1',
  intents: el?.dataset.intents === '1',
  build: el?.dataset.build || '',
  storyLinkFollowers: Number(el?.dataset.storyLinkFollowers ?? 1000) || 0,
  staticHeader: el?.dataset.staticHeader === '1',
  staticHeaderLocked: el?.dataset.staticHeaderLocked === '1',
}

export function pageTitle(title?: string | null): string {
  return title ? `${title} · ${appConfig.name}` : appConfig.name
}
