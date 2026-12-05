<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class NotificationSettingsController extends Controller
{
    public function update(Request $request)
    {
        $validated = $request->validate([
            'notify_events_email' => 'sometimes|boolean',
            'notify_events_push' => 'sometimes|boolean',
            'push_subscription' => 'nullable|array',
        ]);

        $user = $request->user();
        $dataToUpdate = [];

        if (array_key_exists('notify_events_email', $validated)) {
            $dataToUpdate['notify_events_email'] = $validated['notify_events_email'];
        }
        if (array_key_exists('notify_events_push', $validated)) {
            $dataToUpdate['notify_events_push'] = $validated['notify_events_push'];
        }

        if (! empty($dataToUpdate)) {
            $user->update($dataToUpdate);
        }

        // Сохраняем подписку через правильный метод пакета
        if (! empty($validated['push_subscription'])) {
            $sub = $validated['push_subscription'];
            $user->updatePushSubscription(
                $sub['endpoint'],
                $sub['keys']['p256dh'] ?? null,
                $sub['keys']['auth'] ?? null
            );
        }

        return response()->json(['success' => true]);
    }
}
