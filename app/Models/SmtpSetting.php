<?php

namespace App\Models;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class SmtpSetting extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $hidden = ['password'];

    /**
     * The SMTP password is stored encrypted with APP_KEY. Reading falls back to the
     * raw value for rows saved before encryption was added (or if APP_KEY changed).
     */
    protected function password(): Attribute
    {
        return Attribute::make(
            get: function ($value) {
                if ($value === null || $value === '') {
                    return $value;
                }
                try {
                    return Crypt::decryptString($value);
                } catch (DecryptException $e) {
                    return $value;
                }
            },
            set: fn ($value) => $value === null || $value === '' ? null : Crypt::encryptString($value),
        );
    }
}
