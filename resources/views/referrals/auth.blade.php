@extends('referrals.layout')
@section('title', 'এজেন্ট লগইন')
@section('content')
<div class="referral-auth">
    <h1>{{ ['login' => 'এজেন্ট লগইন', 'forgot' => 'পাসওয়ার্ড লিংক', 'reset' => 'নতুন পাসওয়ার্ড'][$mode] }}</h1>
    <form method="post" action="{{ $mode === 'login' ? route('agent.login') : ($mode === 'forgot' ? route('agent.password.email') : route('agent.password.update')) }}" class="referral-form">
        @csrf
        @if($mode === 'reset')<input type="hidden" name="token" value="{{ $token }}">@endif
        <label>ইমেইল<input type="email" name="email" required autocomplete="email" value="{{ old('email', $email ?? '') }}"></label>
        @if($mode !== 'forgot')
            <div x-data="{ shown: false }">
                <label for="agent-password">পাসওয়ার্ড</label>
                <div class="referral-password">
                    <input id="agent-password" type="password" :type="shown ? 'text' : 'password'" name="password" required autocomplete="{{ $mode === 'login' ? 'current-password' : 'new-password' }}" @if($mode === 'reset') minlength="12" @endif>
                    <button type="button" class="referral-password-toggle" aria-controls="agent-password" aria-label="পাসওয়ার্ড দেখান" :aria-pressed="shown" :title="shown ? 'পাসওয়ার্ড লুকান' : 'পাসওয়ার্ড দেখান'" @click="shown = !shown">
                        <x-heroicon-o-eye class="h-5 w-5" x-show="!shown" />
                        <x-heroicon-o-eye-slash class="h-5 w-5" x-show="shown" style="display:none" />
                    </button>
                </div>
            </div>
        @endif
        @if($mode === 'reset')
            <div x-data="{ shown: false }">
                <label for="agent-password-confirmation">পাসওয়ার্ড নিশ্চিত করুন</label>
                <div class="referral-password">
                    <input id="agent-password-confirmation" type="password" :type="shown ? 'text' : 'password'" name="password_confirmation" required minlength="12" autocomplete="new-password">
                    <button type="button" class="referral-password-toggle" aria-controls="agent-password-confirmation" aria-label="নিশ্চিতকরণ পাসওয়ার্ড দেখান" :aria-pressed="shown" :title="shown ? 'নিশ্চিতকরণ পাসওয়ার্ড লুকান' : 'নিশ্চিতকরণ পাসওয়ার্ড দেখান'" @click="shown = !shown">
                        <x-heroicon-o-eye class="h-5 w-5" x-show="!shown" />
                        <x-heroicon-o-eye-slash class="h-5 w-5" x-show="shown" style="display:none" />
                    </button>
                </div>
            </div>
            <p class="referral-muted">পাসওয়ার্ড: কমপক্ষে ১২ অক্ষর, বড় ও ছোট হাতের অক্ষর, সংখ্যা এবং বিশেষ চিহ্ন।</p>
        @endif
        <button class="referral-button"><x-heroicon-o-lock-closed class="h-4 w-4" />{{ $mode === 'login' ? 'লগইন' : ($mode === 'forgot' ? 'লিংক পাঠান' : 'পাসওয়ার্ড সেট করুন') }}</button>
        <a class="referral-link" href="{{ $mode === 'login' ? route('agent.password.request') : route('agent.login') }}">{{ $mode === 'login' ? 'পাসওয়ার্ড সেট / রিসেট' : 'লগইনে ফিরুন' }}</a>
    </form>
</div>
@endsection
