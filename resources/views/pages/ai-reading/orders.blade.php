@extends('../layout/' . $layout)

@section('subhead')
    <title>AI Reading Orders & Reports</title>
@endsection

@section('subcontent')
    <div class="intro-y flex flex-col sm:flex-row items-center mt-8">
        <h2 class="text-lg font-medium mr-auto">AI Reading Orders & Reports</h2>
    </div>

    @if (session('success'))
        <div class="alert alert-success show mb-2 mt-4 text-green-700 bg-green-100 p-4 rounded">
            {{ session('success') }}
        </div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger show mb-2 mt-4 text-red-700 bg-red-100 p-4 rounded">
            {{ session('error') }}
        </div>
    @endif

    <!-- Filter & Search Bar -->
    <div class="intro-y box p-5 mt-5">
        <form method="GET" action="{{ route('admin.aiReadingOrders') }}" class="grid grid-cols-12 gap-4">
            <div class="col-span-12 sm:col-span-4">
                <input type="text" name="search" class="form-control" placeholder="Search by Order ID, User name, phone..." value="{{ request('search') }}">
            </div>
            <div class="col-span-12 sm:col-span-3">
                <select name="reading_type" class="form-select">
                    <option value="">All Types (Palm & Face)</option>
                    <option value="palm" {{ request('reading_type') == 'palm' ? 'selected' : '' }}>🖐 Palm Reading</option>
                    <option value="face" {{ request('reading_type') == 'face' ? 'selected' : '' }}>👤 Face Reading</option>
                </select>
            </div>
            <div class="col-span-12 sm:col-span-3">
                <select name="status" class="form-select">
                    <option value="">All Statuses</option>
                    <option value="completed" {{ request('status') == 'completed' ? 'selected' : '' }}>🟢 Completed</option>
                    <option value="processing" {{ request('status') == 'processing' ? 'selected' : '' }}>🟠 Processing</option>
                    <option value="failed" {{ request('status') == 'failed' ? 'selected' : '' }}>🔴 Failed</option>
                    <option value="refunded" {{ request('status') == 'refunded' ? 'selected' : '' }}>⚪ Refunded</option>
                </select>
            </div>
            <div class="col-span-12 sm:col-span-2 flex space-x-2">
                <button type="submit" class="btn btn-primary w-full">Filter</button>
                <a href="{{ route('admin.aiReadingOrders') }}" class="btn btn-secondary">Reset</a>
            </div>
        </form>
    </div>

    <!-- Orders Table -->
    <div class="intro-y box p-5 mt-5 overflow-x-auto">
        <table class="table table-report table-hover">
            <thead>
                <tr>
                    <th class="whitespace-nowrap">Order ID</th>
                    <th class="whitespace-nowrap">User</th>
                    <th class="whitespace-nowrap">Reading Type</th>
                    <th class="whitespace-nowrap text-center">Scanned Images</th>
                    <th class="whitespace-nowrap text-center">Amount</th>
                    <th class="whitespace-nowrap text-center">Status</th>
                    <th class="whitespace-nowrap text-center">Date</th>
                    <th class="whitespace-nowrap text-center">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($orders as $order)
                    <tr class="intro-x">
                        <td class="font-medium whitespace-nowrap">
                            <span class="text-primary font-bold">#AI-{{ $order->id }}</span>
                        </td>
                        <td class="whitespace-nowrap">
                            <div class="font-medium">{{ $order->user->name ?? 'User #' . $order->user_id }}</div>
                            <div class="text-slate-500 text-xs">{{ $order->user->contactNo ?? 'No Phone' }}</div>
                            <div class="text-slate-400 text-xs">{{ $order->user->email ?? '' }}</div>
                        </td>
                        <td class="whitespace-nowrap">
                            @if ($order->reading_type === 'palm')
                                <span class="badge py-1 px-2 rounded text-xs bg-amber-100 text-amber-800 font-semibold">🖐 Palm Reading</span>
                            @else
                                <span class="badge py-1 px-2 rounded text-xs bg-indigo-100 text-indigo-800 font-semibold">👤 Face Reading</span>
                            @endif
                        </td>
                        <td class="text-center whitespace-nowrap">
                            <div class="flex justify-center items-center space-x-2">
                                @if ($order->right_hand_image_url)
                                    <a href="{{ $order->right_hand_image_url }}" target="_blank" title="Right Hand / Face" class="w-10 h-10 image-fit border rounded overflow-hidden shadow">
                                        <img src="{{ $order->right_hand_image_url }}" alt="Right Hand" class="w-10 h-10 object-cover" onerror="this.onerror=null;this.parentElement.style.display='none';">
                                    </a>
                                @endif
                                @if ($order->left_hand_image_url)
                                    <a href="{{ $order->left_hand_image_url }}" target="_blank" title="Left Hand" class="w-10 h-10 image-fit border rounded overflow-hidden shadow">
                                        <img src="{{ $order->left_hand_image_url }}" alt="Left Hand" class="w-10 h-10 object-cover" onerror="this.onerror=null;this.parentElement.style.display='none';">
                                    </a>
                                @endif
                                @if ($order->face_image_url)
                                    <a href="{{ $order->face_image_url }}" target="_blank" title="Face Scan" class="w-10 h-10 image-fit border rounded overflow-hidden shadow">
                                        <img src="{{ $order->face_image_url }}" alt="Face Scan" class="w-10 h-10 object-cover" onerror="this.onerror=null;this.parentElement.style.display='none';">
                                    </a>
                                @endif
                                @if (!$order->right_hand_image_url && !$order->left_hand_image_url && !$order->face_image_url)
                                    <span class="text-slate-400 text-xs">No images</span>
                                @endif
                            </div>
                        </td>
                        <td class="text-center font-bold text-slate-700 whitespace-nowrap">
                            ₹{{ number_format($order->amount, 2) }}
                        </td>
                        <td class="text-center whitespace-nowrap">
                            @if ($order->status === 'completed')
                                <span class="py-1 px-2 rounded text-xs font-semibold bg-green-100 text-green-700">🟢 Completed</span>
                            @elseif ($order->status === 'processing')
                                <span class="py-1 px-2 rounded text-xs font-semibold bg-yellow-100 text-yellow-800">🟠 Processing</span>
                            @elseif ($order->status === 'failed')
                                <span class="py-1 px-2 rounded text-xs font-semibold bg-red-100 text-red-700" title="{{ $order->failure_reason }}">🔴 Failed</span>
                            @elseif ($order->status === 'refunded')
                                <span class="py-1 px-2 rounded text-xs font-semibold bg-slate-200 text-slate-700">⚪ Refunded</span>
                            @else
                                <span class="py-1 px-2 rounded text-xs bg-slate-100 text-slate-600">{{ ucfirst($order->status) }}</span>
                            @endif
                        </td>
                        <td class="text-center text-xs text-slate-500 whitespace-nowrap">
                            {{ $order->created_at ? $order->created_at->format('d M Y, h:i A') : '-' }}
                        </td>
                        <td class="text-center whitespace-nowrap">
                            <div class="flex justify-center items-center space-x-2">
                                @if ($order->status === 'completed' && $order->pdf_url)
                                    <a href="{{ route('admin.aiReadingViewPdf', $order->id) }}" target="_blank" class="btn btn-sm btn-outline-primary" title="View / Download PDF">
                                        <i data-lucide="file-text" class="w-4 h-4 mr-1"></i> PDF
                                    </a>
                                @endif

                                @if ($order->status !== 'completed' && $order->status !== 'refunded')
                                    <form method="POST" action="{{ route('admin.aiReadingRegenerate', $order->id) }}" onsubmit="return confirm('Re-run AI analysis for Order #AI-{{ $order->id }}?');" class="inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-warning" title="Regenerate Report">
                                            <i data-lucide="refresh-cw" class="w-4 h-4 mr-1"></i> Re-run
                                        </button>
                                    </form>
                                @endif

                                @if ($order->status === 'failed' || ($order->status === 'processing' && $order->created_at < now()->subMinutes(30)))
                                    <form method="POST" action="{{ route('admin.aiReadingRefund', $order->id) }}" onsubmit="return confirm('Refund ₹{{ $order->amount }} to user wallet for Order #AI-{{ $order->id }}?');" class="inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Refund Wallet">
                                            <i data-lucide="corner-up-left" class="w-4 h-4 mr-1"></i> Refund
                                        </button>
                                    </form>
                                @endif

                                <form method="POST" action="{{ route('admin.aiReadingDeleteOrder', $order->id) }}" onsubmit="return confirm('Are you sure you want to delete Order #AI-{{ $order->id }}?');" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete Order">
                                        <i data-lucide="trash-2" class="w-4 h-4 mr-1"></i> Delete
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center text-slate-500 py-6">
                            No AI reading orders found.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="mt-4">
            {{ $orders->links() }}
        </div>
    </div>
@endsection
