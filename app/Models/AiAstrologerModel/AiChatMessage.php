<?php

namespace App\Models\AiAstrologerModel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AiChatMessage extends Model
{
    use HasFactory;

    protected $table = 'ai_chat_messages';

    protected $fillable = [
        'session_id',
        'user_id',
        'ai_astrologer_id',
        'sender_type',
        'message',
        'sequence_no',
        'status',
        'idempotency_key',
        'provider',
        'model',
        'prompt_tokens',
        'output_tokens',
        'total_tokens',
    ];

    protected $casts = [
        'sequence_no' => 'integer',
        'prompt_tokens' => 'integer',
        'output_tokens' => 'integer',
        'total_tokens' => 'integer',
    ];

    public function session()
    {
        return $this->belongsTo(AiChatSession::class, 'session_id', 'session_id');
    }
}

