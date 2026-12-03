<?php

namespace App\Services\Notifications;

use App\Events\AppNotificationCreated;
use App\Jobs\SendFcmPushJob;
use App\Models\AppNotification;
use App\Models\PushNotification;
use App\Models\Rtlh;
use App\Models\User;
use Illuminate\Support\Collection;
use Throwable;

class BakawanNotificationService
{
    /**
     * Persist both legacy push_notifications history and GuacPanel in-app notifications,
     * broadcast via Reverb when available, and dispatch FCM HTTP v1 push messages.
     *
     * @param  iterable<int, User>  $users
     * @param  array<string, mixed>  $meta
     */
    public function notifyUsers(iterable $users, string $title, string $body, array $meta = [], ?int $actorId = null): int
    {
        $includeActor = (bool) ($meta['include_actor'] ?? false);
        $recipients = collect($users)
            ->filter(static fn (mixed $user): bool => $user instanceof User)
            ->unique('id')
            ->reject(static fn (User $user): bool => ! $includeActor && $actorId !== null && (int) $user->id === (int) $actorId)
            ->values();

        if ($recipients->isEmpty()) {
            return 0;
        }

        $tokens = [];
        $notifType = (string) ($meta['type'] ?? 'info');

        foreach ($recipients as $recipient) {
            PushNotification::create([
                'id_user' => $recipient->id,
                'title' => $title,
                'body' => $body,
            ]);

            $appNotif = AppNotification::create([
                'user_id' => $recipient->id,
                'created_by' => $actorId,
                'scope' => 'user',
                'type' => $notifType,
                'title' => $title,
                'message' => $body,
                'data' => $meta !== [] ? $meta : null,
            ]);

            try {
                event(new AppNotificationCreated($appNotif));
            } catch (Throwable) {
                // Keep HTTP flow resilient when Reverb server is offline in local/CI environments
            }

            if (is_string($recipient->fcm_token) && trim($recipient->fcm_token) !== '') {
                $tokens[] = trim($recipient->fcm_token);
            }
        }

        $tokens = array_values(array_unique($tokens));
        if ($tokens !== [] && app(FcmV1Service::class)->isConfigured()) {
            match (config('services.fcm.dispatch_mode', 'after_response')) {
                'sync' => SendFcmPushJob::dispatchSync($tokens, $title, $body, $meta),
                'queue' => SendFcmPushJob::dispatch($tokens, $title, $body, $meta),
                default => SendFcmPushJob::dispatchAfterResponse($tokens, $title, $body, $meta),
            };
        }

        return $recipients->count();
    }

    public function notifyOnRtlhCreated(Rtlh $rtlh, User $actor): int
    {
        return $this->notifyUsers(
            $this->verifiersAndAdmins(),
            'RTLH BARU',
            "RTLH dengan NIK {$rtlh->nik} ({$rtlh->nama_lengkap}) ditambahkan oleh {$actor->name}.",
            ['rtlh_id' => $rtlh->id, 'type' => 'info'],
            $actor->id,
        );
    }

    public function notifyOnRtlhUpdated(Rtlh $rtlh, User $actor): int
    {
        return $this->notifyUsers(
            $this->verifiersAndAdmins(),
            'PERUBAHAN RTLH',
            "RTLH dengan NIK {$rtlh->nik} ({$rtlh->nama_lengkap}) diperbarui oleh {$actor->name}.",
            ['rtlh_id' => $rtlh->id, 'type' => 'info'],
            $actor->id,
        );
    }

    public function notifyOnRtlhCatatan(Rtlh $rtlh, User $actor): int
    {
        $targets = $this->verifiersAndAdmins();
        if ($rtlh->user instanceof User) {
            $targets->push($rtlh->user);
        }

        return $this->notifyUsers(
            $targets,
            'CATATAN RTLH',
            "RTLH dengan NIK {$rtlh->nik} diberi catatan oleh {$actor->name}.",
            ['rtlh_id' => $rtlh->id, 'type' => 'warning'],
            $actor->id,
        );
    }

    public function notifyOnRtlhVerified(Rtlh $rtlh, User $actor, string $statusLabel): int
    {
        if ($rtlh->user instanceof User) {
            $this->notifyUsers(
                [$rtlh->user],
                'VERIFIKASI RTLH',
                "Usulan RTLH dengan NIK {$rtlh->nik} berstatus {$statusLabel}.",
                ['rtlh_id' => $rtlh->id, 'type' => 'success'],
                $actor->id,
            );
        }

        return $this->notifyUsers(
            $this->verifiersAndAdmins(),
            'HASIL VERIFIKASI RTLH',
            "RTLH dengan NIK {$rtlh->nik} diverifikasi ({$statusLabel}) oleh {$actor->name}.",
            ['rtlh_id' => $rtlh->id, 'type' => 'info'],
            $actor->id,
        );
    }

    public function notifyOnRtlhVerificationCancelled(Rtlh $rtlh, User $actor): int
    {
        if ($rtlh->user instanceof User) {
            $this->notifyUsers(
                [$rtlh->user],
                'BATAL VERIFIKASI RTLH',
                "Verifikasi RTLH dengan NIK {$rtlh->nik} dibatalkan.",
                ['rtlh_id' => $rtlh->id, 'type' => 'warning'],
                $actor->id,
            );
        }

        return $this->notifyUsers(
            $this->verifiersAndAdmins(),
            'BATAL VERIFIKASI RTLH',
            "Verifikasi RTLH dengan NIK {$rtlh->nik} dibatalkan oleh {$actor->name}.",
            ['rtlh_id' => $rtlh->id, 'type' => 'warning'],
            $actor->id,
        );
    }

    /**
     * @return Collection<int, User>
     */
    private function verifiersAndAdmins(): Collection
    {
        return User::query()
            ->whereHas('roles', static function ($query): void {
                $query->whereIn('name', ['Admin', 'TFL']);
            })
            ->get();
    }
}
