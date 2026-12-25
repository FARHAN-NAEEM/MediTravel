<input type="hidden" name="submission_key" value="{{ old('submission_key', $submissionKey ?? (string) \Illuminate\Support\Str::uuid()) }}">
<div class="referral-form-grid">
    <label>রোগীর নাম<input name="name" required maxlength="120" autocomplete="name" value="{{ old('name') }}"></label>
    <label>রোগী / অভিভাবকের ফোন<input type="tel" name="phone" required maxlength="32" autocomplete="tel" value="{{ old('phone') }}"></label>
    <label>জেলা<input name="district" maxlength="100" value="{{ old('district') }}"></label>
    @foreach([
        ['hospital_id', 'requested_hospital', 'হাসপাতাল', 'অন্য হাসপাতালের নাম', $hospitals],
        ['treatment_id', 'requested_treatment', 'ট্রিটমেন্ট', 'অন্য ট্রিটমেন্টের নাম', $treatments],
    ] as [$selectName, $customName, $label, $customLabel, $options])
        <div class="referral-form-grid referral-span" x-data="{ selected: @js((string) old($selectName, '')), custom: @js((string) old($customName, '')) }">
            <label>{{ $label }}
                <select name="{{ $selectName }}" x-model="selected" :disabled="!selected && custom.trim() !== ''">
                    <option value="">এখনো নির্বাচন হয়নি</option>
                    @foreach($options as $option)
                        <option value="{{ $option->id }}" @selected(old($selectName) == $option->id)>{{ $option->name }}</option>
                    @endforeach
                </select>
            </label>
            <label>{{ $customLabel }}
                <input name="{{ $customName }}" maxlength="160" value="{{ old($customName) }}" x-model="custom"
                    :disabled="selected !== ''" placeholder="তালিকায় না থাকলে লিখুন">
            </label>
        </div>
    @endforeach
    <label class="referral-span">সহায়তার প্রয়োজন (সংক্ষেপে)<textarea name="request_summary" rows="3" maxlength="1000">{{ old('request_summary') }}</textarea></label>
</div>
<label class="referral-check"><input type="checkbox" name="contact_consent" value="1" required @checked(old('contact_consent'))><span>{{ ($public ?? false) ? 'আমি রোগী বা অনুমোদিত অভিভাবক। এই অনুরোধ নিয়ে Asian Health Connect আমার সঙ্গে যোগাযোগ করতে পারবে।' : 'রোগী বা অনুমোদিত অভিভাবক এই যোগাযোগের অনুরোধ পাঠাতে আমাকে অনুমতি দিয়েছেন।' }}</span></label>
<p class="referral-muted">শুধু প্রাথমিক যোগাযোগের অনুরোধ। মেডিকেল রিপোর্ট, পাসপোর্ট বা বিস্তারিত রোগের ইতিহাস এখানে দেবেন না। বিদেশের হাসপাতালে তথ্য পাঠাতে আলাদা সম্মতি নেওয়া হবে।</p>
