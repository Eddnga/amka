<?php

namespace App\Support;

use App\Models\{Delivery, InventoryItem, Material, Paper, Supplier};
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{DB, Storage};
use Illuminate\Support\Str;

/** Receiving goods: everything in the delivery and its papers are saved together, or nothing is */
class Deliveries
{
    /**
     * @param array<array{type:string, id:int, qty:float, cost:?float}> $lines type is item or material
     * @param array<array{kind:string, number:?string, file:UploadedFile}> $papers
     */
    public static function receive(array $lines, string $date, ?string $supplier = null, ?string $note = null, array $papers = []): Delivery
    {
        $files = [];
        try {
            return DB::transaction(function () use ($lines, $date, $supplier, $note, $papers, &$files) {
                $name = trim(preg_replace('/\s+/', ' ', (string) $supplier));
                $from = $name === '' ? null : (Supplier::whereRaw('lower(name) = ?', [mb_strtolower($name)])->first() ?? Supplier::create(['name' => $name]));
                $d = Delivery::create(['number' => 'tmp' . bin2hex(random_bytes(8)), 'supplier_id' => $from?->id, 'received_on' => $date, 'note' => $note, 'user_id' => auth()->id()]);
                $d->update(['number' => sprintf('DEL-%04d', $d->id)]);
                foreach ($papers as $p) {
                    $files[] = self::paper($d, $p['kind'], $p['number'] ?? null, $p['file'])->file;
                }
                $ref = collect($papers)->pluck('number')->filter()->first() ?? $d->number;

                // Always in the same order, so two deliveries at once can't block each other
                foreach (collect($lines)->sortBy(fn ($l) => $l['type'] . sprintf('%09d', $l['id'])) as $l) {
                    $qty = (float) $l['qty'];
                    if ($l['type'] === 'material') {
                        Stock::add(Material::findOrFail($l['id']), $qty, round(($l['cost'] ?? 0) / $qty, 4), 'received', null,
                            ['supplier_id' => $from?->id, 'reference' => $ref, 'received_on' => $date, 'delivery_id' => $d->id]);
                    } else {
                        Inventory::receive(InventoryItem::findOrFail($l['id']), $qty, $ref, null, $d, $l['cost'] ?? null);
                    }
                }

                return $d;
            }, 5);
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($files);
            throw $e;
        }
    }

    /** Papers hold prices and suppliers, so they are kept out of the public folder and only the store team can open them */
    public static function paper(Delivery $d, string $kind, ?string $number, UploadedFile $file): Paper
    {
        // What the file really is, never what the sender called it
        $mime = (string) $file->getMimeType();
        $ext = array_search($mime, Paper::TYPES, true);
        abort_if($ext === false, 422, 'Use a photo or a PDF.');
        $size = $file->getSize();
        $path = Storage::disk('local')->putFileAs('papers/' . now()->format('Y-m'), $file, Str::random(32) . '.' . $ext);
        abort_unless((bool) $path, 500, 'The paper could not be stored. Check that the storage folder can be written to.');

        return $d->papers()->create(['kind' => $kind, 'number' => $number, 'file' => $path, 'mime' => $mime, 'size' => $size, 'user_id' => auth()->id()]);
    }
}
