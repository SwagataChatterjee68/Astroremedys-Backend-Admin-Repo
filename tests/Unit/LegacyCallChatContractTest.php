<?php

namespace Tests\Unit;

use App\Http\Controllers\API\User\ChatRequestController;
use App\Models\UserModel\CallRequest;
use App\Models\UserModel\ChatRequest;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionMethod;

class LegacyCallChatContractTest extends TestCase
{
    public function test_chat_session_id_is_stable_for_both_participants(): void
    {
        $request = new ChatRequest();
        $request->setRawAttributes([
            'id' => 17,
            'userId' => 41,
            'astrologerId' => 9,
        ]);

        $method = new ReflectionMethod(ChatRequestController::class, 'chatSessionId');
        $method->setAccessible(true);

        $controller = (new ReflectionClass(ChatRequestController::class))->newInstanceWithoutConstructor();
        $this->assertSame('chat_41_73', $method->invoke($controller, $request, 73));
        $this->assertSame('chat_41_73', $method->invoke($controller, $request, 73));
    }

    public function test_call_credential_payload_has_one_canonical_call_identifier(): void
    {
        $request = new CallRequest();
        $request->setRawAttributes([
            'id' => 23,
            'userId' => 41,
            'astrologerId' => 9,
            'call_type' => 11,
            'call_method' => 'agora',
            'token' => 'redacted-token',
            'channelName' => 'astro_call_23',
        ]);

        $method = new ReflectionMethod(\App\Http\Controllers\API\User\CallRequestController::class, 'callCredentialPayload');
        $method->setAccessible(true);
        $controller = (new ReflectionClass(\App\Http\Controllers\API\User\CallRequestController::class))->newInstanceWithoutConstructor();
        $payload = $method->invoke($controller, $request);

        $this->assertSame(23, $payload['requestId']);
        $this->assertSame($payload['requestId'], $payload['callRequestId']);
        $this->assertSame($payload['requestId'], $payload['callId']);
        $this->assertSame('astro_call_23', $payload['channelName']);
        $this->assertSame('agora', $payload['call_method']);
    }
}
