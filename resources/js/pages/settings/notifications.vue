<script setup lang="ts">
import { computed } from 'vue'
import { fetchNotificationSettings, updateNotificationSettings } from '@/api/settings'
import SettingsLinkRow from '@/components/Settings/SettingsLinkRow.vue'
import SettingsLoadError from '@/components/Settings/SettingsLoadError.vue'
import SettingsNotice from '@/components/Settings/SettingsNotice.vue'
import SettingsPage from '@/components/Settings/SettingsPage.vue'
import SettingsSection from '@/components/Settings/SettingsSection.vue'
import SettingsSkeleton from '@/components/Settings/SettingsSkeleton.vue'
import SwitchRow from '@/components/SwitchRow.vue'
import { useGroupsConfig } from '@/composables/useGroups'
import { useSettingsResource } from '@/composables/useSettings'
import type { NotificationPatch } from '@/types/settings'

const TYPES: { key: keyof NotificationPatch; label: string; hint: string }[] = [
  { key: 'notify_like', label: 'Likes', hint: 'When someone likes your post.' },
  { key: 'notify_comment', label: 'Comments', hint: 'When someone comments on your post.' },
  { key: 'notify_mention', label: 'Mentions', hint: 'When someone mentions you.' },
  { key: 'notify_follow', label: 'Follows', hint: 'When someone follows you.' },
]

const EMAIL_TYPES: { key: keyof NotificationPatch; label: string; hint: string }[] = [
  { key: 'send_email_new_follower', label: 'New followers', hint: 'When someone follows you.' },
  { key: 'send_email_new_follower_request', label: 'Follow requests', hint: 'When someone asks to follow you.' },
  { key: 'send_email_on_share', label: 'Shares', hint: 'When someone shares your post.' },
  { key: 'send_email_on_like', label: 'Likes', hint: 'When someone likes your post.' },
  { key: 'send_email_on_mention', label: 'Mentions', hint: 'When someone mentions you.' },
  { key: 'send_email_on_comment', label: 'Comments', hint: 'When someone comments on your post.' },
  { key: 'send_email_on_dm', label: 'Direct messages', hint: 'When someone sends you a direct message.' },
  { key: 'send_weekly_email', label: 'Weekly email', hint: 'Receive the weekly email digest.' },
  { key: 'felipemateus_wants_updates', label: 'Pixelfed Brasil updates', hint: 'News from this server.' },
]

const notifications = useSettingsResource({
  section: 'notifications',
  fetch: fetchNotificationSettings,
  update: updateNotificationSettings,
})

const settings = computed(() => notifications.data.value)
const groups = useGroupsConfig()
</script>

<template>
  <SettingsPage page="Notifications" title="Notifications" :status="notifications.status.value">
    <SettingsSkeleton v-if="notifications.query.isPending.value" :rows="5" />
    <SettingsLoadError v-else-if="notifications.query.isError.value" @retry="notifications.query.refetch()" />

    <template v-else-if="settings">
      <SettingsSection title="In Pixelfed" footer="Turning these off stops them everywhere.">
        <SwitchRow
          :model-value="settings.notify_collections"
          label="Collections"
          hint="When someone adds your post to a collection, here or on another server."
          @update:model-value="(value) => notifications.save({ notify_collections: value })"
        />
        <SwitchRow
          :model-value="settings.notify_starter_kits"
          label="Starter kits"
          hint="When someone adds you to a starter kit, here or on another server."
          @update:model-value="(value) => notifications.save({ notify_starter_kits: value })"
        />
        <SwitchRow
          :model-value="settings.notify_story_shares"
          label="Posts in stories"
          hint="When someone adds your post to their story, here or on another server."
          @update:model-value="(value) => notifications.save({ notify_story_shares: value })"
        />
      </SettingsSection>

      <SettingsSection v-if="groups.isSuccess.value" title="Groups">
        <SettingsLinkRow
          label="Group notifications"
          hint="Likes, comments, requests and a level for each group."
          :to="{ name: 'settingsGroupNotifications' }"
        />
      </SettingsSection>

      <SettingsNotice v-if="!settings.push_available" icon="notifications-outline">
        <p>Push notifications aren't set up on this server yet. Your choices are saved and apply once they are.</p>
      </SettingsNotice>
      <SettingsNotice v-else-if="!settings.push_active" icon="notifications-outline">
        <p>Turn on notifications in the Pixelfed app to get these on your phone.</p>
      </SettingsNotice>

      <SettingsSection title="Push notifications" footer="These apply to every device where push notifications are on.">
        <SwitchRow
          v-for="type in TYPES"
          :key="type.key"
          :model-value="settings[type.key]"
          :label="type.label"
          :hint="type.hint"
          @update:model-value="(value) => notifications.save({ [type.key]: value })"
        />
      </SettingsSection>

      <SettingsSection title="Email notifications" footer="Choose which updates reach your email address.">
        <SwitchRow
          v-for="type in EMAIL_TYPES"
          :key="type.key"
          :model-value="settings[type.key]"
          :label="type.label"
          :hint="type.hint"
          @update:model-value="(value) => notifications.save({ [type.key]: value })"
        />
      </SettingsSection>
    </template>
  </SettingsPage>
</template>
