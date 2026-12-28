<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\SoftDeletes;

class User extends Authenticatable
{
    use HasFactory, Notifiable, SoftDeletes;

    protected $fillable = ['username', 'email', 'password', 'role'];

    protected $hidden = ['password', 'remember_token'];

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isStaff(): bool
    {
        return $this->role === 'staff';
    }

    public function isViewer(): bool
    {
        return $this->role === 'viewer';
    }

    public function allowsLetters(?string $type = null): bool
    {
        if ($this->isAdmin()) return true;
        if (!$this->isStaff() || !in_array($this->letter_access, ['bank', 'general', 'both'], true)) return false;

        return $type === null || $this->letter_access === 'both' || $this->letter_access === $type;
    }

    public function canManageLetter(BankLetter $letter): bool
    {
        return $this->isAdmin() || (
            (int) $letter->created_by === (int) $this->id &&
            $this->allowsLetters($letter->details['type'] ?? 'bank')
        );
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class, 'created_by');
    }
}
