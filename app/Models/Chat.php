<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Chat extends Model
{
    use HasFactory;
    protected $table = 'chats';
    protected $fillable = [
        'senderId',
        'senderName',
        'message',
        'receiverId',
        'conversation_id',
        'chat_request_id',
        'type',
        'is_intro',
        'intro_key',
    ];

    const TYPE_USER = 0;
    const TYPE_ASTROLOGER = 1;
}
