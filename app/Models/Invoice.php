<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Invoice extends Model
{
    protected $fillable = [
        'user_id', 'reference', 'invoice_number', 'items', 'subtotal', 'tax', 'total',
        'currency', 'status', 'due_at', 'paid_at', 'payment_id', 'pdf_path', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'items'    => 'array',
            'subtotal' => 'decimal:2',
            'tax'      => 'decimal:2',
            'total'    => 'decimal:2',
            'due_at'   => 'date',
            'paid_at'  => 'datetime',
        ];
    }

    public function getStatusColorAttribute(): string
    {
        return match ($this->status) {
            'draft'     => 'gray',
            'sent'      => 'blue',
            'paid'      => 'green',
            'overdue'   => 'red',
            'cancelled' => 'gray',
            default     => 'gray',
        };
    }

    public static function generateInvoiceNumber(): string
    {
        $count = static::whereYear('created_at', date('Y'))->count() + 1;
        return 'INV-' . date('Y') . '-' . str_pad($count, 5, '0', STR_PAD_LEFT);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }
}
