<?php

namespace Plugins\Contacts\Models;

use App\Models\User;
use App\Support\Traits\Auditable;
use App\Support\Traits\HasUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ContactMessage extends Model
{
    use Auditable, HasFactory, HasUuid, SoftDeletes;

    public const TYPE_INCOMING = 'incoming';

    public const TYPE_EMAIL_REPLY = 'email_reply';

    public const TYPE_PRIVATE_NOTE = 'private_note';

    protected $table = 'contact_messages';

    protected $fillable = [
        'contact_id',
        'type',
        'sender_type',
        'user_id',
        'recipient_email',
        'content',
        'delivery_status',
        'delivery_error',
        'metadata',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    /**
     * The contact thread this message belongs to.
     */
    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class, 'contact_id');
    }

    /**
     * Author user (if written by an authenticated administrator/agent).
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Check if message is a private note.
     */
    public function isPrivateNote(): bool
    {
        return $this->type === self::TYPE_PRIVATE_NOTE;
    }

    /**
     * Check if message is an email reply sent to the contact.
     */
    public function isEmailReply(): bool
    {
        return $this->type === self::TYPE_EMAIL_REPLY;
    }

    /**
     * Check if message is the incoming original message.
     */
    public function isIncoming(): bool
    {
        return $this->type === self::TYPE_INCOMING;
    }
}
