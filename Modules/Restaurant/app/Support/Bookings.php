<?php

namespace Modules\Restaurant\Support;

use Carbon\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Modules\Restaurant\Models\FloorTable;
use Modules\Restaurant\Models\TableBooking;

/** Rules every table booking must follow, whether a guest or the staff makes it. */
class Bookings
{
    /** How long a booking keeps its table when a free one is looked for. */
    private const HOLD_MINUTES = 120;

    public static function rules(): array
    {
        return [
            'name'         => 'required|string|max:100',
            'phone'        => 'nullable|string|max:20',
            'email'        => 'nullable|email|max:100',
            'booking_date' => 'required|date_format:Y-m-d',
            'booking_time' => 'required|date_format:H:i',
            'party_size'   => 'required|integer|min:1|max:50',
            'notes'        => 'nullable|string|max:500',
        ];
    }

    /** The table must be one of this restaurant's tables. */
    public static function tableRule(): \Illuminate\Validation\Rules\Exists
    {
        return Rule::exists('restaurant.tables', 'id')->where('branch_id', Tenancy::branch()?->id);
    }

    /** Book a chosen table. */
    public static function create(array $data, string $errorBag = 'default'): TableBooking
    {
        self::rejectPast($data, $errorBag);

        $table = FloorTable::with('chairs')->findOrFail($data['table_id']);
        if ($data['party_size'] > $table->seats()) {
            self::fail('party_size', "{$table->table_no} seats {$table->seats()}. Choose a bigger table or a smaller party.", $errorBag);
        }

        return TableBooking::create($data + ['status' => 'pending']);
    }

    /** Book without choosing a table: the smallest one that fits and is free around that time. */
    public static function createAnyTable(array $data, string $errorBag = 'default'): TableBooking
    {
        self::rejectPast($data, $errorBag);

        $tables = FloorTable::with('chairs')->get()->sortBy(fn (FloorTable $t) => [$t->seats(), $t->id]);
        $fits   = $tables->filter(fn (FloorTable $t) => $t->seats() >= $data['party_size']);
        if ($fits->isEmpty()) {
            self::fail('party_size', $tables->isEmpty()
                ? 'Online booking is not available yet. Please send us a message instead.'
                : "Our largest table seats {$tables->last()->seats()}. For a bigger group, please send us a message below.", $errorBag);
        }

        $wanted = Carbon::parse($data['booking_time']);
        $busy   = TableBooking::whereIn('table_id', $fits->pluck('id'))
            ->whereDate('booking_date', $data['booking_date'])
            ->whereIn('status', ['pending', 'confirmed'])
            ->get()
            ->filter(fn ($b) => abs($wanted->diffInMinutes(Carbon::parse($b->booking_time))) < self::HOLD_MINUTES)
            ->pluck('table_id');

        $table = $fits->first(fn (FloorTable $t) => ! $busy->contains($t->id));
        if (! $table) {
            self::fail('booking_time', 'We are fully booked around that time. Please choose another time.', $errorBag);
        }

        return TableBooking::create($data + ['table_id' => $table->id, 'status' => 'pending']);
    }

    private static function rejectPast(array $data, string $errorBag): void
    {
        $at = Carbon::createFromFormat('Y-m-d H:i', "{$data['booking_date']} {$data['booking_time']}", LocalTime::zone());
        if ($at->lt(LocalTime::now())) {
            self::fail($data['booking_date'] < LocalTime::today() ? 'booking_date' : 'booking_time',
                'That time has already passed. Please choose a later time.', $errorBag);
        }
    }

    private static function fail(string $field, string $message, string $errorBag): never
    {
        throw ValidationException::withMessages([$field => $message])->errorBag($errorBag);
    }
}
