<?php

namespace App\Console\Commands;

use App\Models\ProductivityItem;
use App\Notifications\ItemReminderNotification;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\DB;

class SendItemReminders extends Command
{
    protected $signature = 'productivity:send-reminders';

    protected $description = 'Send pending reminders for productivity items at notify_at.';

    public function handle(): int
    {
        $now = Carbon::now();

        $items = ProductivityItem::query()
            ->whereNull('notified_at')
            ->where('is_done', false)
            ->whereNotNull('notify_at')
            ->where('notify_at', '<=', $now)
            ->get();

        foreach ($items as $item) {
            // respect snooze
            if ($item->snooze_until && $item->snooze_until->isFuture()) {
                continue;
            }

            $recipient = $item->assignedTo ?: $item->user;
            if (! $recipient) {
                continue;
            }

            Notification::send($recipient, new ItemReminderNotification($item));

            $item->update(['notified_at' => $now]);
        }

        return 0;
    }
}
