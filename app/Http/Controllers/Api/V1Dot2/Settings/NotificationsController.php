<?php

namespace App\Http\Controllers\Api\V1Dot2\Settings;

use App\Models\User;
use App\Models\UserSetting;
use App\Services\AccountService;
use App\Services\CollectionNotificationService;
use App\Services\NotificationAppGatewayService;
use App\Services\StarterKitNotificationService;
use App\Services\StoryShareService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class NotificationsController extends BaseSettingsController
{
    public const TYPES = ['like', 'follow', 'mention', 'comment'];

    public const EMAIL_FIELDS = [
        'send_email_new_follower',
        'send_email_new_follower_request',
        'send_email_on_share',
        'send_email_on_like',
        'send_email_on_mention',
        'send_email_on_comment',
        'send_email_on_dm',
        'send_weekly_email',
        'felipemateus_wants_updates',
    ];

    public function show(Request $request): JsonResponse
    {
        $user = $this->authorizeRequest($request, 'read');

        return $this->json($this->format($user));
    }

    public function update(Request $request): JsonResponse
    {
        $user = $this->authorizeRequest($request, 'write');

        $rules = [
            CollectionNotificationService::SETTING => 'sometimes|boolean',
            StarterKitNotificationService::SETTING => 'sometimes|boolean',
            StoryShareService::NOTIFY => 'sometimes|boolean',
        ];
        foreach (self::TYPES as $type) {
            $rules['notify_'.$type] = 'sometimes|boolean';
        }
        foreach (self::EMAIL_FIELDS as $field) {
            $rules[$field] = 'sometimes|boolean';
        }
        $this->validate($request, $rules);

        $emailFields = array_values(array_filter(self::EMAIL_FIELDS, fn (string $field) => $request->has($field)));
        if ($emailFields !== []) {
            $settings = UserSetting::query()->firstOrCreate(['user_id' => $user->id]);
            foreach ($emailFields as $field) {
                $settings->{$field} = $request->boolean($field);
            }
            $settings->save();
            Cache::forget(AccountService::CACHE_PF_ACCT_SETTINGS_KEY.$user->profile_id);
        }

        if ($request->has(CollectionNotificationService::SETTING)) {
            CollectionNotificationService::setEnabled(
                UserSetting::query()->firstOrCreate(['user_id' => $user->id]),
                $request->boolean(CollectionNotificationService::SETTING)
            );
        }

        if ($request->has(StarterKitNotificationService::SETTING)) {
            StarterKitNotificationService::setEnabled(
                UserSetting::query()->firstOrCreate(['user_id' => $user->id]),
                $request->boolean(StarterKitNotificationService::SETTING)
            );
        }

        if ($request->has(StoryShareService::NOTIFY)) {
            StoryShareService::set(
                UserSetting::query()->firstOrCreate(['user_id' => $user->id]),
                StoryShareService::NOTIFY,
                $request->boolean(StoryShareService::NOTIFY)
            );
        }

        foreach (self::TYPES as $type) {
            $field = 'notify_'.$type;
            if ($request->has($field)) {
                $user->{$field} = $request->boolean($field);
            }
        }

        $user->save();

        return $this->json($this->format($user));
    }

    protected function format(User $user): array
    {
        $res = [
            'push_available' => (bool) NotificationAppGatewayService::enabled(),
            'push_active' => (bool) $user->notify_enabled && ! empty($user->expo_token),
        ];

        foreach (self::TYPES as $type) {
            $res['notify_'.$type] = (bool) $user->{'notify_'.$type};
        }

        $res[CollectionNotificationService::SETTING] = CollectionNotificationService::enabled((int) $user->profile_id);
        $res[StarterKitNotificationService::SETTING] = StarterKitNotificationService::enabled((int) $user->profile_id);
        $res[StoryShareService::NOTIFY] = StoryShareService::setting((int) $user->profile_id, StoryShareService::NOTIFY);

        $settings = UserSetting::query()->where('user_id', $user->id)->first();
        foreach (self::EMAIL_FIELDS as $field) {
            $res[$field] = (bool) $settings?->{$field};
        }

        return $res;
    }
}
