<?php

namespace App\Services;

use App\Models\ClassSession;
use Illuminate\Support\Facades\Log;

/**
 * Creates a Google Calendar event with a Google Meet room for each class.
 *
 * Turn it on with GOOGLE_MEET_ENABLED=true plus the service account details in .env
 * (see README-WEEK2.md). Until then every class gets MEET_FALLBACK_URL
 * (e.g. the coordinator's permanent Meet room) so you can test everything else.
 */
class MeetService
{
    /** @return array{link:?string, event_id:?string} */
    public function create(ClassSession $class): array
    {
        $fallback = ['link' => config('services.meet.fallback_url'), 'event_id' => null];

        if (!config('services.meet.enabled')) {
            return $fallback;
        }
        if (!class_exists(\Google\Client::class)) {
            Log::warning('Meet: run "composer require google/apiclient" to enable Google Meet.');
            return $fallback;
        }

        try {
            $class->loadMissing('student', 'teacher');

            $client = new \Google\Client();
            $client->setAuthConfig(storage_path('app/' . config('services.meet.credentials_file')));
            $client->setScopes([\Google\Service\Calendar::CALENDAR_EVENTS]);
            $client->setSubject(config('services.meet.organizer_email')); // domain-wide delegation

            $calendar = new \Google\Service\Calendar($client);
            $event = new \Google\Service\Calendar\Event([
                'summary' => $class->subject . ': ' . $class->student->name . ' with ' . $class->teacher->name,
                'start' => ['dateTime' => $class->starts_at->copy()->utc()->toRfc3339String(), 'timeZone' => 'UTC'],
                'end' => ['dateTime' => $class->endsAt()->utc()->toRfc3339String(), 'timeZone' => 'UTC'],
                'attendees' => collect([$class->student->email, $class->teacher->email])->filter()->map(fn ($e) => ['email' => $e])->values()->all(),
                'conferenceData' => ['createRequest' => [
                    'requestId' => 'ls-' . $class->id . '-' . uniqid(),
                    'conferenceSolutionKey' => ['type' => 'hangoutsMeet'],
                ]],
            ]);
            $created = $calendar->events->insert('primary', $event, ['conferenceDataVersion' => 1, 'sendUpdates' => 'all']);

            return ['link' => $created->getHangoutLink() ?: $fallback['link'], 'event_id' => $created->getId()];
        } catch (\Throwable $e) {
            Log::error('Meet create failed: ' . $e->getMessage());
            return $fallback;
        }
    }

    public function cancel(ClassSession $class): void
    {
        if (!config('services.meet.enabled') || !$class->calendar_event_id || !class_exists(\Google\Client::class)) {
            return;
        }
        try {
            $client = new \Google\Client();
            $client->setAuthConfig(storage_path('app/' . config('services.meet.credentials_file')));
            $client->setScopes([\Google\Service\Calendar::CALENDAR_EVENTS]);
            $client->setSubject(config('services.meet.organizer_email'));
            (new \Google\Service\Calendar($client))->events->delete('primary', $class->calendar_event_id, ['sendUpdates' => 'all']);
        } catch (\Throwable $e) {
            Log::error('Meet cancel failed: ' . $e->getMessage());
        }
    }
}
