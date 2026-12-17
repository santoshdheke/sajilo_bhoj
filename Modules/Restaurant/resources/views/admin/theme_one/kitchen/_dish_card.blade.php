{{-- One dish line of an accepted order: the cook moves dishes one by one (Modules\Restaurant\Support\KitchenFlow). --}}
@php
    $order     = $dish->order;
    $waitMins  = (int) $order->created_at->diffInMinutes(now());
    $isUrgent  = $waitMins >= 15;
    $position  = $order->items->search(fn ($i) => $i->id === $dish->id) + 1;
    $total     = $order->items->count();
    $colIndex  = $columns->search(fn ($c) => $c->slug === $dish->board_column);
    $nextCol   = $colIndex !== false ? $columns->get($colIndex + 1) : null;
    $waitingOn = $order->items->filter(fn ($i) => $i->id !== $dish->id && $i->board_column !== $dish->board_column)->count();
    $orderData = json_encode([
        'id'            => $order->id,
        'order_no'      => $order->order_no,
        'table_no'      => $order->table->table_no ?? ucfirst(str_replace('_', ' ', $order->order_type)),
        'customer_name' => $order->customer_name,
        'status'        => $order->status,
        'notes'         => $order->notes,
        'created_at'    => $order->created_at->toIso8601String(),
        'items'         => $order->items->map(fn ($i) => [
            'name'     => $i->name,
            'quantity' => $i->quantity,
            'note'     => $i->note,
            'column'   => $i->board_column,
        ])->toArray(),
    ]);
@endphp

<div class="kds-card kds-dish"
     id="kds-item-{{ $dish->id }}"
     data-id="{{ $order->id }}"
     data-item-id="{{ $dish->id }}"
     data-order="{{ $orderData }}"
     onclick="openOrder({{ $order->id }})">

    <div class="kds-card-strip"></div>

    <div class="kds-card-body">
        <div class="d-flex align-items-center justify-content-between mb-1">
            <span class="kds-order-no">{{ $order->order_no }}</span>
            <span class="kds-table-tag">{{ $order->table->table_no ?? ucfirst(str_replace('_', ' ', $order->order_type)) }}</span>
        </div>

        <div class="kds-dish-name">
            <span class="kds-qty">{{ $dish->quantity }}×</span>
            <span>{{ $dish->name }}</span>
        </div>
        @if($dish->note)
        <div class="kds-item-note mt-1" style="margin-left:0;white-space:normal;">
            <i class="bi bi-chat-left-text me-1"></i>{{ $dish->note }}
        </div>
        @endif

        <div class="kds-dish-meta">
            Dish {{ $position }} of {{ $total }}
            @if($order->customer_name) · <i class="bi bi-person"></i> {{ $order->customer_name }} @endif
        </div>
    </div>

    <div class="kds-card-foot" onclick="event.stopPropagation()">
        <span class="kds-timer {{ $isUrgent ? 'urgent' : '' }}"
              data-ts="{{ $order->created_at->toIso8601String() }}">
            <i class="bi bi-clock{{ $isUrgent ? '-fill' : '' }} me-1"></i>
            <span class="timer-val">{{ $waitMins < 1 ? 'Just now' : $waitMins . ' min' }}</span>
        </span>

        @if($nextCol)
            <button class="kds-act kds-act-primary"
                    onclick="dishAction(event, {{ $order->id }}, {{ $dish->id }}, '{{ $nextCol->slug }}')">
                <i class="bi bi-arrow-right"></i>{{ Str::words($nextCol->name, 1, '') }}
            </button>
        @else
            {{-- Last column: the order is served as a whole once its other dishes are here too. --}}
            <span class="kds-waiting" title="The order is served when all its dishes are ready">
                <i class="bi bi-hourglass-split"></i>Waiting for {{ $waitingOn }} more
            </span>
        @endif
    </div>
</div>
