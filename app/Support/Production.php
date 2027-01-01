<?php

namespace App\Support;

use App\Models\{Batch, Material, Variant};
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** A batch's journey: plan ─► start (materials leave the store) ─► stages ─► finish (products enter stock) */
class Production
{
    /** The stages set in Shop content, e.g. Cutting, Making, Finishing, Quality check */
    public static function stages(): array
    {
        return Content::lines('production_stages') ?: ['Making'];
    }

    public static function plan(array $data): Batch
    {
        return DB::transaction(function () use ($data) {
            $batch = Batch::create($data + ['code' => 'tmp' . bin2hex(random_bytes(6))]);
            $batch->update(['code' => sprintf('B-%04d', $batch->id)]);
            $batch->log("Planned {$batch->planned} pcs", $batch->note);

            return $batch;
        }, 10);
    }

    /** @return array<array{0:Material,1:float}> what the recipe says this batch needs */
    public static function needs(Batch $batch): array
    {
        return $batch->variant->product->recipe()->with('material')->get()
            ->map(fn ($l) => [$l->material, round($l->qty * $batch->planned, 3)])->all();
    }

    public static function start(Batch $batch): void
    {
        self::expect($batch, 'planned');
        DB::transaction(function () use ($batch) {
            $needs = self::needs($batch);
            Stock::lock(Material::class, array_map(fn ($n) => $n[0]->id, $needs));
            Stock::require($needs);
            $cost = 0;
            foreach ($needs as [$material, $qty]) {
                $cost += Stock::take($material, $qty, 'used', $batch);
            }
            $batch->update(['status' => 'active', 'stage' => self::stages()[0], 'started_at' => now(), 'material_cost' => $cost]);
            $batch->log('Started: ' . $batch->stage, $needs ? 'Materials taken from the store: ' . implode(', ', array_map(fn ($n) => $n[0]->name . ' ' . qty($n[1]) . ' ' . $n[0]->unit, $needs)) : 'No recipe, so no materials were taken.');
        }, 10);
    }

    public static function moveTo(Batch $batch, string $stage, ?string $note): void
    {
        self::expect($batch, 'active');
        $batch->update(['stage' => $stage]);
        $batch->log('Moved to ' . $stage, $note);
    }

    /** More material was needed (+), or some was left over (-) */
    public static function adjust(Batch $batch, Material $material, float $qty, ?string $note): void
    {
        self::expect($batch, 'active');
        DB::transaction(function () use ($batch, $material, $qty, $note) {
            $cost = $qty > 0 ? Stock::take($material, $qty, 'used', $batch, $note) : -Stock::putBack($batch, 'unused', $material, -$qty);
            $batch->update(['material_cost' => max(0, round($batch->material_cost + $cost, 2))]);
            $batch->log(($qty > 0 ? 'Used more ' : 'Returned unused ') . $material->name . ': ' . qty(abs($qty)) . ' ' . $material->unit, $note);
        }, 10);
    }

    public static function finish(Batch $batch, int $good, int $rejected, float $labour, float $other, ?string $note): void
    {
        self::expect($batch, 'active');
        DB::transaction(function () use ($batch, $good, $rejected, $labour, $other, $note) {
            $batch->update(['status' => 'done', 'stage' => null, 'good' => $good, 'rejected' => $rejected, 'labour_cost' => $labour, 'other_cost' => $other, 'finished_at' => now()]);
            if ($good > 0) {
                Stock::add($batch->variant, $good, round($batch->unitCost(), 4), 'produced', $batch, ['batch_id' => $batch->id, 'reference' => $batch->code]);
            }
            $batch->log("Finished: {$good} good" . ($rejected ? ", {$rejected} rejected" : ''), $note);
        }, 10);
    }

    public static function cancel(Batch $batch, ?string $note): void
    {
        if (! $batch->isOpen()) {
            self::expect($batch, 'active');
        }
        DB::transaction(function () use ($batch, $note) {
            Stock::putBack($batch, 'unused');
            $batch->update(['status' => 'cancelled', 'stage' => null, 'material_cost' => 0]);
            $batch->log('Cancelled, materials returned to the store', $note);
        }, 10);
    }

    /** Refuse an action that no longer fits, e.g. finishing the same batch twice from two phones */
    private static function expect(Batch $batch, string $status): void
    {
        $now = Batch::whereKey($batch->id)->value('status');
        if ($now !== $status) {
            throw ValidationException::withMessages(['batch' => 'This batch is already "' . Batch::STATUS[$now] . '". Refresh the page to see it.']);
        }
    }
}
