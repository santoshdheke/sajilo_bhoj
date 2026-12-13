<?php

namespace Modules\Restaurant\Support;

use Illuminate\Support\Collection;
use Modules\Restaurant\Models\ContactMessage;
use Modules\Restaurant\Models\Order;
use Modules\Restaurant\Models\TableBooking;
use Modules\Restaurant\Models\User;

/** What the bell in the admin header shows: things waiting for somebody to act on them. */
class Notifications
{
    /** @return Collection<int, array{icon: string, title: string, sub: string, url: string}> */
    public static function for(User $user): Collection
    {
        $list = collect();

        if ($user->hasPermission('orders.manage')) {
            $list = $list->concat(Order::with('table')->where('status', 'pending')->latest('id')->limit(5)->get()
                ->map(fn (Order $o) => [
                    'icon' => 'bi-receipt', 'title' => "New order {$o->order_no}",
                    'sub'  => ($o->table?->table_no ?? $o->order_type_label) . ' · ' . $o->created_at->diffForHumans(),
                    'url'  => route('admin.order.index', ['search' => $o->order_no]),
                ]));
        }

        if ($user->hasPermission('tables.manage')) {
            $list = $list->concat(TableBooking::with('floorTable')->where('status', 'pending')
                ->whereDate('booking_date', '>=', LocalTime::today())
                ->orderBy('booking_date')->orderBy('booking_time')->limit(5)->get()
                ->map(fn (TableBooking $b) => [
                    'icon' => 'bi-calendar-event', 'title' => "Booking request: {$b->name}",
                    'sub'  => $b->booking_date->format('d M') . ', ' . $b->time_formatted . " · {$b->party_size} guests · " . $b->floorTable?->table_no,
                    'url'  => route('admin.table.index') . '#bookings',
                ]))
                ->concat(ContactMessage::whereNull('read_at')->latest('id')->limit(5)->get()
                    ->map(fn (ContactMessage $m) => [
                        'icon' => 'bi-envelope', 'title' => "Message from {$m->name}", 'sub' => $m->subject,
                        'url'  => route('admin.message.index'),
                    ]));
        }

        return $list;
    }
}
