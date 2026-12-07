<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use HasFactory;
    protected $guarded = [];

    /** Total in the currency that was charged, e.g. "$300.00" or "Rp 5.055.000". */
    public function formattedTotal(): string
    {
        return \App\Support\Money::format($this->total_amount, $this->currency ?? 'USD');
    }

    public function totalInUsd(): float
    {
        return \App\Support\Money::toUsd($this->total_amount, $this->currency ?? 'USD');
    }

    public function orders()
    {
        return $this->hasMany(Order::class, 'payment_id', 'id');
    }
}
