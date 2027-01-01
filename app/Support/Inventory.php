<?php

namespace App\Support;

use App\Models\{Delivery, InventoryItem, InventoryMovement, InventoryRequest, InventorySlip, User};
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The store: tools, equipment and supplies. Works like the store in CHED Ops.
 *
 *   Everyone signed in      ─► sees the items, asks for them, sees what they are holding
 *   Storekeeper, production ─► adds items, receives stock, runs the store desk, corrects counts
 *
 * Raw materials and finished products are NOT here: they have their own stock, tied to batches and sales.
 * The quantity never goes below zero, and every change is a movement with who and when.
 */
class Inventory
{
    public static function runsStore(?User $user = null): bool
    {
        return ($user ?? auth()->user())->can_do('store', 'production');
    }

    public static function receive(InventoryItem $item, float $qty, ?string $reference = null, ?string $note = null, ?Delivery $delivery = null, ?float $cost = null): void
    {
        DB::transaction(function () use ($item, $qty, $reference, $note, $delivery, $cost) {
            self::lock([$item->id]);
            self::move($item, 'received', $qty, ['reference' => $reference, 'note' => $note, 'delivery_id' => $delivery?->id, 'cost' => $cost]);
            if ($cost > 0) {
                $item->update(['unit_cost' => round($cost / $qty, 2)]);    // the latest price
            }
        }, 10);
    }

    /** After a count: set the quantity to what is really there */
    public static function count(InventoryItem $item, float $counted, string $why): void
    {
        DB::transaction(function () use ($item, $counted, $why) {
            self::lock([$item->id]);
            $change = round($counted - $item->refresh()->quantity, 2);
            if ($change == 0) {
                self::stop('counted', 'That is already the count.');
            }
            self::move($item, 'count', $change, ['note' => $why]);
        }, 10);
    }

    /**
     * The store desk. One slip for the visit, one movement for each item.
     *
     * @param array{person_id?:?int, name?:?string, phone?:?string, note?:?string, signature?:?string} $who
     * @param array<array{id:int, qty:float, due?:?string}> $lines
     */
    public static function desk(string $direction, array $who, array $lines): InventorySlip
    {
        return DB::transaction(function () use ($direction, $who, $lines) {
            $ids = array_column($lines, 'id');
            self::lock($ids);
            $items = InventoryItem::findMany($ids)->keyBy('id');
            $person = ! empty($who['person_id']) ? User::findOrFail($who['person_id']) : null;
            $name = $person?->name ?? trim(preg_replace('/\s+/', ' ', (string) ($who['name'] ?? '')));
            if ($name === '') {
                self::stop('name', 'Say who it is.');
            }
            $holder = self::holder($person, $name);

            $slip = InventorySlip::create(['number' => 'tmp' . bin2hex(random_bytes(8)), 'direction' => $direction, 'person_id' => $person?->id, 'name' => $name,
                'phone' => $who['phone'] ?? null, 'note' => $who['note'] ?? null, 'signature' => self::signature($who['signature'] ?? null), 'user_id' => auth()->id()]);
            $slip->update(['number' => sprintf($direction === 'out' ? 'OUT-%04d' : 'IN-%04d', $slip->id)]);

            foreach ($lines as $l) {
                $item = $items[$l['id']] ?? self::stop('lines', 'One of the items is no longer in the list. Refresh the page.');
                $qty = round((float) $l['qty'], 2);
                if ($direction === 'out') {
                    if (! $item->active) {
                        self::stop('lines', "{$item->name} is no longer stocked.");
                    }
                    self::move($item, 'issued', -$qty, ['slip_id' => $slip->id, 'holder' => $holder, 'note' => $slip->note, 'due_back' => $item->returnable ? ($l['due'] ?? null ?: null) : null]);
                } else {
                    $has = self::held($item, $holder);
                    if ($qty > $has) {
                        self::stop('lines', $has > 0 ? "{$name} has only {$item->amount($has)} of {$item->name}." : "{$name} does not have any {$item->name}.");
                    }
                    self::move($item, 'returned', $qty, ['slip_id' => $slip->id, 'holder' => $holder, 'note' => $slip->note]);
                }
            }

            return $slip;
        }, 10);
    }

    public static function give(InventoryRequest $r, ?string $due, ?string $reply): InventorySlip
    {
        return DB::transaction(function () use ($r, $due, $reply) {
            self::handle($r, 'issued', $reply);

            return self::desk('out', ['person_id' => $r->user_id, 'note' => $r->reason], [['id' => $r->item_id, 'qty' => $r->quantity, 'due' => $due]]);
        }, 10);
    }

    /** Only the first answer counts, even if two people press a button at once */
    public static function handle(InventoryRequest $r, string $status, ?string $reply = null): void
    {
        $done = InventoryRequest::whereKey($r->id)->where('status', 'waiting')->update(['status' => $status, 'reply' => $reply, 'handled_by' => auth()->id(), 'handled_at' => now()]);
        if (! $done) {
            self::stop('request', 'This request was already answered.');
        }
    }

    /**
     * Returnable things still out, overdue first.
     * @return Collection<array{item:InventoryItem, holder:string, name:string, phone:?string, person_id:?int, qty:float, since:\Carbon\Carbon, due:?\Carbon\Carbon, late:bool}>
     */
    public static function out(?string $holder = null): Collection
    {
        return InventoryMovement::with('item', 'slip')->whereNotNull('holder')->whereHas('item', fn ($q) => $q->where('returnable', true))
            ->when($holder, fn ($q) => $q->where('holder', $holder))->orderBy('id')->get()
            ->groupBy(fn ($m) => $m->item_id . '|' . $m->holder)
            ->map(function ($rows) {
                $qty = round(-$rows->sum('quantity'), 2);
                if ($qty <= 0) {
                    return null;
                }
                // Returns are taken as the oldest loans first, so "since" and "due" belong to what is really still out
                $back = $rows->where('type', 'returned')->sum('quantity');
                $open = $rows->where('type', 'issued')->filter(function ($m) use (&$back) {
                    $used = min($back, -$m->quantity);
                    $back -= $used;

                    return -$m->quantity - $used > 0.001;
                });
                $last = $open->last();
                $due = $open->pluck('due_back')->filter()->sort()->first();

                return ['item' => $last->item, 'holder' => $last->holder, 'name' => $last->slip?->name ?? 'Unknown', 'phone' => $last->slip?->phone, 'person_id' => $last->slip?->person_id,
                    'qty' => $qty, 'since' => $open->first()->created_at, 'due' => $due, 'late' => $due !== null && $due->lt(today())];
            })->filter()->sortBy(fn ($r) => [$r['late'] ? 0 : 1, $r['due']?->timestamp ?? PHP_INT_MAX, $r['name']])->values();
    }

    public static function holder(?User $person, string $name = ''): string
    {
        return $person ? 'u:' . $person->id : 'n:' . mb_strtolower($name);
    }

    public static function held(InventoryItem $item, string $holder): float
    {
        return round(-(float) InventoryMovement::where('item_id', $item->id)->where('holder', $holder)->sum('quantity'), 2);
    }

    private static function move(InventoryItem $item, string $type, float $change, array $extra): void
    {
        $item->refresh();
        $left = round($item->quantity + $change, 2);
        if ($left < 0) {
            self::stop('lines', "Only {$item->amount()} of {$item->name} in the store.");
        }
        $item->forceFill(['quantity' => $left])->save();
        InventoryMovement::create($extra + ['item_id' => $item->id, 'type' => $type, 'quantity' => $change, 'balance' => $left, 'user_id' => auth()->id()]);
    }

    /** Hold these items until the change is saved, always in the same order */
    private static function lock(array $ids): void
    {
        InventoryItem::whereKey($ids)->update(['updated_at' => now()]);
    }

    private static function signature(?string $s): ?string
    {
        if (! $s) {
            return null;
        }
        $png = str_starts_with($s, 'data:image/png;base64,') && strlen($s) < 300_000 ? base64_decode(substr($s, 22), true) : false;
        if (! $png || ! str_starts_with($png, "\x89PNG\r\n\x1a\n")) {
            self::stop('signature', 'The signature could not be read. Clear it and sign again.');
        }

        return $s;
    }

    private static function stop(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
