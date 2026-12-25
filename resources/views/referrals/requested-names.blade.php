@if($case->requested_hospital || $case->requested_treatment)
    <dl class="referral-details">
        @if($case->requested_hospital)<div><dt>অনুরোধ করা হাসপাতাল</dt><dd class="break-words">{{ $case->requested_hospital }}</dd></div>@endif
        @if($case->requested_treatment)<div><dt>অনুরোধ করা ট্রিটমেন্ট</dt><dd class="break-words">{{ $case->requested_treatment }}</dd></div>@endif
    </dl>
@endif
