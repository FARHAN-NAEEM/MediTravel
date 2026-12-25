@if($agent->canToggleStatus(auth()->user()))
    <details @if($errors->any() && (string) old('status_agent') === (string) $agent->id) open @endif>
        <summary class="referral-button cursor-pointer whitespace-nowrap {{ $agent->is_active ? 'referral-status-off' : 'referral-status-on' }}">
            {{ $agent->is_active ? 'নিষ্ক্রিয় করুন' : 'সক্রিয় করুন' }}
        </summary>
        <form class="referral-form w-56 max-w-[calc(100vw-4rem)]" method="post" action="{{ route('referral-ops.agents.status', $agent) }}">
            @csrf
            <input type="hidden" name="status_agent" value="{{ $agent->id }}">
            <input type="hidden" name="is_active" value="{{ $agent->is_active ? '0' : '1' }}">
            @if(! $agent->is_active && ! $agent->approved_at)
                <label><span>আমাদের প্রাপ্ত কমিশনে এজেন্টের অংশ (%) <span class="text-red-700" aria-hidden="true">*</span></span>
                    <input type="number" name="status_percentage" min="0" max="100" step="0.01" inputmode="decimal" required
                        value="{{ (string) old('status_agent') === (string) $agent->id ? old('status_percentage') : '' }}">
                </label>
            @endif
            <label><span>পরিবর্তনের কারণ <span class="text-red-700" aria-hidden="true">*</span></span>
                <textarea name="status_reason" rows="2" maxlength="1000" required>{{ (string) old('status_agent') === (string) $agent->id ? old('status_reason') : '' }}</textarea>
            </label>
            <button class="referral-button {{ $agent->is_active ? 'referral-status-off' : 'referral-status-on' }}">নিশ্চিত করুন</button>
        </form>
    </details>
@else
    <small>পুনরায় চালু করতে সুপার অ্যাডমিনের অনুমোদন প্রয়োজন</small>
@endif
