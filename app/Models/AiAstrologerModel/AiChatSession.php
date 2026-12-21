<?php

namespace App\Models\AiAstrologerModel;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AiChatSession extends Model
{
    use HasFactory;

    protected $table = 'ai_chat_sessions';

    protected $fillable = [
        'session_id',
        'session_version',
        'user_id',
        'ai_astrologer_id',
        'rate_per_minute',
        'initial_wallet',
        'max_seconds',
        'started_at',
        'expires_at',
        'ended_at',
        'status',
        'termination_reason',
        'billable_seconds',
        'deduction',
        'history_id',
        'is_read_only',
    ];

    protected $casts = [
        'rate_per_minute' => 'float',
        'initial_wallet' => 'float',
        'max_seconds' => 'integer',
        'billable_seconds' => 'integer',
        'deduction' => 'float',
        'is_read_only' => 'boolean',
        'started_at' => 'datetime',
        'expires_at' => 'datetime',
        'ended_at' => 'datetime',
    ];

    public function astrologer()
    {
        return $this->belongsTo(AiAstrologer::class, 'ai_astrologer_id', 'id');
    }

    public function messages()
    {
        return $this->hasMany(AiChatMessage::class, 'session_id', 'session_id')
            ->orderBy('sequence_no', 'asc')
            ->orderBy('id', 'asc');
    }

    public function history()
    {
        return $this->belongsTo(AiChatHistory::class, 'history_id', 'id');
    }
}

