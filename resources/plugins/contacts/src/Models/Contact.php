<?php

namespace Plugins\Contacts\Models;

use App\Models\User;
use App\Support\Traits\Auditable;
use App\Support\Traits\HasUuid;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Crypt;

class Contact extends Model
{
    use Auditable, HasFactory, HasUuid, SoftDeletes;

    protected $table = 'contacts';

    protected $fillable = [
        'name',
        'email',
        'phone',
        'address',
        'subject',
        'content',
        'status',
        'is_read',
        'replied_at',
        'replied_by',
        'ip_address',
        'user_agent',
        'custom_fields',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_read' => 'boolean',
            'replied_at' => 'datetime',
            'custom_fields' => 'array',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    /**
     * Confidential content attribute with graceful encryption/decryption fallback.
     */
    protected function content(): Attribute
    {
        return Attribute::make(
            get: function (?string $value) {
                if ($value === null || $value === '') {
                    return $value;
                }
                try {
                    return Crypt::decryptString($value);
                } catch (DecryptException) {
                    return $value;
                }
            },
            set: function (?string $value) {
                if ($value === null || $value === '') {
                    return $value;
                }
                try {
                    Crypt::decryptString($value);

                    return $value;
                } catch (DecryptException) {
                    return Crypt::encryptString($value);
                }
            }
        );
    }

    /**
     * Address attribute with graceful encryption/decryption fallback.
     */
    protected function address(): Attribute
    {
        return Attribute::make(
            get: function (?string $value) {
                if ($value === null || $value === '') {
                    return $value;
                }
                try {
                    return Crypt::decryptString($value);
                } catch (DecryptException) {
                    return $value;
                }
            },
            set: function (?string $value) {
                if ($value === null || $value === '') {
                    return $value;
                }
                try {
                    Crypt::decryptString($value);

                    return $value;
                } catch (DecryptException) {
                    return Crypt::encryptString($value);
                }
            }
        );
    }

    /**
     * Messages/timeline associated with the contact.
     */
    public function messages(): HasMany
    {
        return $this->hasMany(ContactMessage::class, 'contact_id')->orderBy('created_at', 'asc');
    }

    /**
     * The admin user who answered or resolved this contact.
     */
    public function responder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'replied_by');
    }

    /**
     * Scope a query to only include unread contacts.
     */
    public function scopeUnread(Builder $query): Builder
    {
        return $query->where('is_read', false);
    }

    /**
     * Scope a query to filter by status.
     */
    public function scopeStatus(Builder $query, string $status): Builder
    {
        return $query->where('status', $status);
    }
}
