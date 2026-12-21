import { mount } from '@vue/test-utils'
import { describe, expect, it } from 'vitest'
import AccountLabelBadge from '@/components/AccountLabelBadge.vue'

describe('AccountLabelBadge', () => {
  it('shows the label and its saved colors as text', () => {
    const wrapper = mount(AccountLabelBadge, {
      props: {
        label: {
          label: 'Popular',
          description: 'Popular on Pixelfed Brasil',
          background_color: '#FEF9C3',
          text_color: '#CA8A04',
        },
      },
    })

    expect(wrapper.text()).toBe('Popular')
    expect(wrapper.attributes('title')).toBe('Popular on Pixelfed Brasil')
    expect(wrapper.attributes('style')).toContain('background-color: #FEF9C3')
    expect(wrapper.attributes('style')).toContain('color: #CA8A04')
  })

  it('renders nothing without a label', () => {
    expect(mount(AccountLabelBadge, { props: { label: null } }).find('[data-account-label]').exists()).toBe(false)
  })
})
