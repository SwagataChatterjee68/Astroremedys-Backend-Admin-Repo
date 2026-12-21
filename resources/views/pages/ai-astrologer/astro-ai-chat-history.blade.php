@extends('../layout/' . $layout)

@section('subhead')
    <title>Astro AI Chat History</title>
@endsection

@section('subcontent')
    <div class="intro-y flex flex-col sm:flex-row items-center mt-8">
        <h2 class="text-lg font-medium mr-auto">💬 Astro AI Chat History & Sessions</h2>
        <div class="w-full sm:w-auto flex mt-4 sm:mt-0">
            <a href="{{ route('admin.astroAiSettings') }}" class="btn btn-outline-primary shadow-sm flex items-center">
                <i data-lucide="settings" class="w-4 h-4 mr-1.5"></i> Astro AI Settings
            </a>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success show mb-2 mt-4 text-green-700 bg-green-100 p-4 rounded flex items-center">
            <i data-lucide="check-circle" class="w-5 h-5 mr-2"></i> {{ session('success') }}
        </div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger show mb-2 mt-4 text-red-700 bg-red-100 p-4 rounded flex items-center">
            <i data-lucide="alert-circle" class="w-5 h-5 mr-2"></i> {{ session('error') }}
        </div>
    @endif

    <!-- Filter & Search Bar (Exact same pattern as Palm Reading Orders) -->
    <div class="intro-y box p-5 mt-5">
        <form method="GET" action="{{ route('admin.astroAiChatHistory') }}" class="grid grid-cols-12 gap-4">
            <div class="col-span-12 sm:col-span-4">
                <label class="form-label text-xs font-semibold text-slate-600 mb-1">Search</label>
                <input type="text" name="search" class="form-control" placeholder="Search by Chat ID, User name, phone..." value="{{ request('search') }}">
            </div>
            <div class="col-span-12 sm:col-span-3">
                <label class="form-label text-xs font-semibold text-slate-600 mb-1">From Date</label>
                <input type="date" name="from_date" class="form-control" value="{{ request('from_date') }}">
            </div>
            <div class="col-span-12 sm:col-span-3">
                <label class="form-label text-xs font-semibold text-slate-600 mb-1">To Date</label>
                <input type="date" name="to_date" class="form-control" value="{{ request('to_date') }}">
            </div>
            <div class="col-span-12 sm:col-span-2 flex items-end space-x-2">
                <button type="submit" class="btn btn-primary w-full">Filter</button>
                <a href="{{ route('admin.astroAiChatHistory') }}" class="btn btn-secondary">Reset</a>
            </div>
        </form>
    </div>

    <!-- Chat History Table -->
    <div class="intro-y box p-5 mt-5 overflow-x-auto">
        <table class="table table-report table-hover">
            <thead>
                <tr>
                    <th class="whitespace-nowrap">Chat ID</th>
                    <th class="whitespace-nowrap">User</th>
                    <th class="whitespace-nowrap">Astrologer</th>
                    <th class="whitespace-nowrap text-center">Chat Rate</th>
                    <th class="whitespace-nowrap text-center">Duration</th>
                    <th class="whitespace-nowrap text-center">Total Amount</th>
                    <th class="whitespace-nowrap text-center">Status</th>
                    <th class="whitespace-nowrap text-center">Date & Time</th>
                    <th class="whitespace-nowrap text-center">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($chats as $chat)
                    @php
                        $durationSeconds = (int) ($chat->chat_duration ?? 0);
                        $mins = floor($durationSeconds / 60);
                        $secs = $durationSeconds % 60;
                        $formattedDuration = $mins . 'm ' . str_pad($secs, 2, '0', STR_PAD_LEFT) . 's';

                        $dateDisplay = '-';
                        if ($chat->created_at) {
                            $dateDisplay = is_string($chat->created_at) 
                                ? date('d M Y, h:i A', strtotime($chat->created_at))
                                : $chat->created_at->format('d M Y, h:i A');
                        } elseif ($chat->updated_at) {
                            $dateDisplay = is_string($chat->updated_at)
                                ? date('d M Y, h:i A', strtotime($chat->updated_at))
                                : $chat->updated_at->format('d M Y, h:i A');
                        }
                    @endphp
                    <tr class="intro-x">
                        <td class="font-medium whitespace-nowrap">
                            <span class="text-primary font-bold">#CHAT-{{ $chat->id }}</span>
                        </td>
                        <td class="whitespace-nowrap">
                            <div class="font-medium">{{ $chat->user->name ?? 'User #' . $chat->user_id }}</div>
                            <div class="text-slate-500 text-xs">{{ $chat->user->contactNo ?? ($chat->user->phone ?? 'No Phone') }}</div>
                            <div class="text-slate-400 text-xs">{{ $chat->user->email ?? '' }}</div>
                        </td>
                        <td class="whitespace-nowrap">
                            <span class="badge py-1 px-2.5 rounded text-xs bg-indigo-100 text-indigo-800 font-semibold inline-flex items-center">
                                🤖 {{ $chat->astrologer->name ?? 'Astro AI' }}
                            </span>
                        </td>
                        <td class="text-center font-semibold text-slate-700 whitespace-nowrap">
                            {{ $currency }}{{ number_format((float) ($chat->chat_rate ?? 10), 2) }}/min
                        </td>
                        <td class="text-center whitespace-nowrap">
                            <span class="py-1 px-2 rounded text-xs bg-slate-100 font-mono text-slate-700">
                                ⏱️ {{ $formattedDuration }}
                            </span>
                        </td>
                        <td class="text-center font-bold text-slate-800 whitespace-nowrap">
                            {{ $currency }}{{ number_format((float) ($chat->deduction ?? 0), 2) }}
                        </td>
                        <td class="text-center whitespace-nowrap">
                            @if ((int) ($chat->is_free ?? 0) === 1 || empty($chat->deduction))
                                <span class="py-1 px-2 rounded text-xs font-semibold bg-blue-100 text-blue-700">🔵 Free Chat</span>
                            @else
                                <span class="py-1 px-2 rounded text-xs font-semibold bg-green-100 text-green-700">🟢 Completed</span>
                            @endif
                        </td>
                        <td class="text-center text-xs text-slate-500 whitespace-nowrap">
                            {{ $dateDisplay }}
                        </td>
                        <td class="text-center whitespace-nowrap">
                            <form method="POST" action="{{ route('admin.astroAiDeleteChatHistory', $chat->id) }}" onsubmit="return confirm('Are you sure you want to delete chat session #CHAT-{{ $chat->id }}?');" class="inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete Chat History">
                                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="text-center py-8 text-slate-400">
                            <i data-lucide="message-square" class="w-8 h-8 mx-auto mb-2 opacity-40"></i>
                            <div>No Astro AI chat sessions found.</div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <div class="intro-y col-span-12 flex flex-wrap sm:flex-row sm:flex-nowrap items-center mt-5">
        {{ $chats->links() }}
    </div>
@endsection

