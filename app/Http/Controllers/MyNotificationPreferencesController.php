<?php

namespace App\Http\Controllers;

use App\Services\UserNotificationPreferenceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MyNotificationPreferencesController extends Controller
{
    public function __construct(
        private readonly UserNotificationPreferenceService $preferences,
    ) {}

    public function edit()
    {
        $user = Auth::user();
        $prefs = $this->preferences->formDefaults((int) $user->id);
        $events = config('notification.events', []);
        $eventGroups = config('notification.event_groups', []);

        return view('my.notification-preferences', [
            'prefs' => $prefs,
            'events' => $events,
            'eventGroups' => $eventGroups,
        ]);
    }

    public function update(Request $request)
    {
        $user = Auth::user();
        $events = array_keys(config('notification.events', []));

        $channels = ['web' => [], 'email' => []];

        foreach (['web', 'email'] as $channel) {
            $channels[$channel]['*'] = $request->boolean($channel.'_master');
            $eventInput = $request->input($channel.'_events', []);
            if (! is_array($eventInput)) {
                $eventInput = [];
            }
            foreach ($events as $eventKey) {
                $channels[$channel][$eventKey] = filter_var(
                    $eventInput[$eventKey] ?? true,
                    FILTER_VALIDATE_BOOLEAN
                );
            }
        }

        $this->preferences->syncForUser((int) $user->id, $channels);

        return redirect()
            ->route('my.notification-preferences')
            ->with('success', 'บันทึกการตั้งค่าการแจ้งเตือนของคุณแล้ว');
    }
}
