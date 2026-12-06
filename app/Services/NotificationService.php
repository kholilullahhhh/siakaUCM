<?php

namespace App\Services;

use App\Models\Student;
use App\Models\User;
use App\Notifications\SiakaDatabaseNotification;
use Illuminate\Support\Collection;

class NotificationService
{
    public function notify(User $user, string $title, string $message, string $type, array $data = []): void
    {
        $user->notify(new SiakaDatabaseNotification($title, $message, $type, $data));
    }

    public function notifyMany(iterable $userIds, string $title, string $message, string $type, array $data = []): int
    {
        $ids = collect($userIds)->map(fn ($id) => (int) $id)->unique()->filter()->all();

        if ($ids === []) {
            return 0;
        }

        $users = User::whereIn('id', $ids)->get();
        $notification = new SiakaDatabaseNotification($title, $message, $type, $data);

        foreach ($users as $user) {
            $user->notify($notification);
        }

        return $users->count();
    }

    public function notifyStudent(Student $student, string $title, string $message, string $type, array $data = []): void
    {
        if (! $student->user_id) {
            return;
        }

        $user = User::find($student->user_id);

        if ($user) {
            $this->notify($user, $title, $message, $type, $data);
        }
    }

    public function notifyUsers(Collection $users, string $title, string $message, string $type, array $data = []): int
    {
        return $this->notifyMany($users->pluck('id')->all(), $title, $message, $type, $data);
    }
}
