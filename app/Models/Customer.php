<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'address',
        'points',
        'total_purchases',
        'is_active',
    ];

    protected $casts = [
        'points' => 'integer',
        'total_purchases' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }

    // Add points based on purchase amount
    public function addPoints($amount)
    {
        // 1 point for every 10000 spent
        $points = floor($amount / 10000);
        $this->points += $points;
        $this->total_purchases += $amount;
        $this->save();
    }

    // Redeem points
    public function redeemPoints($points)
    {
        if ($this->points >= $points) {
            $this->points -= $points;
            $this->save();
            return true;
        }
        return false;
    }
}
