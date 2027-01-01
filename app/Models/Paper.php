<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A photo or PDF that proves a delivery */
class Paper extends Model
{
    public const KINDS = ['note' => 'Delivery note', 'invoice' => 'Invoice', 'receipt' => 'Receipt', 'order' => 'Purchase order', 'other' => 'Other paper'];
    public const TYPES = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'pdf' => 'application/pdf'];

    protected $fillable = ['delivery_id', 'kind', 'number', 'file', 'mime', 'size', 'user_id'];

    public function delivery() { return $this->belongsTo(Delivery::class); }
    public function user() { return $this->belongsTo(User::class); }

    public function label(): string { return self::KINDS[$this->kind] . ($this->number ? ' ' . $this->number : ''); }
    public function isPhoto(): bool { return $this->mime !== 'application/pdf'; }
}
