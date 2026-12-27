<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class BankLetter extends Model
{
    use SoftDeletes;

    protected $fillable = ['details'];
    protected $casts = ['details' => 'array'];
}
