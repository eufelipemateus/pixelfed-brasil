import { describe, expect, it, vi } from 'vitest'
import { router } from '@/router'

vi.mock('@/layouts/AppShell.vue', () => ({ default: {} }))

describe('public page links', () => {
  it.each([
    ['/terms', '/site/terms', 'terms'],
    ['/privacy', '/site/privacy', 'privacy'],
    ['/kb/community-guidelines', '/site/kb/community-guidelines', 'communityGuidelines'],
    ['/legal-notice', '/site/legal-notice', 'legalNotice'],
  ])('resolves %s to the same page as %s', (legacy, canonical, name) => {
    const destination = router.resolve(legacy)
    const expected = router.resolve(canonical)

    expect(destination.name).toBe(name)
    expect(destination.meta.guestStandalone).toBe(true)
    expect(destination.matched.at(-1)?.components).toEqual(expected.matched.at(-1)?.components)
    expect(destination.matched.at(-1)?.props).toEqual(expected.matched.at(-1)?.props)
  })
})
