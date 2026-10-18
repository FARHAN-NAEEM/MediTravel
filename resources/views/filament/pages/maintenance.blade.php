<x-filament-panels::page>
    <x-filament::section>
        <div class="flex flex-wrap items-center justify-between gap-4">
            <x-filament::badge :color="$maintenance['enabled'] ? 'warning' : 'success'" size="lg">
                {{ $maintenance['enabled'] ? 'মেইনটেন্যান্স অন · দর্শকদের প্রবেশ বন্ধ' : 'মেইনটেন্যান্স অফ · ওয়েবসাইট চালু' }}
            </x-filament::badge>
            {{ $this->changeStateAction }}
        </div>
        <dl class="mt-6 space-y-4 text-sm">
            <div>
                <dt class="font-semibold text-gray-950 dark:text-white">দর্শকদের জন্য বার্তা</dt>
                <dd class="mt-2 text-gray-600 dark:text-gray-400">{{ $maintenance['message'] }}</dd>
            </div>
            @if($maintenance['updated_at'])
                <div>
                    <dt class="font-semibold text-gray-950 dark:text-white">সর্বশেষ পরিবর্তন</dt>
                    <dd class="mt-2 text-gray-600 dark:text-gray-400">{{ \Illuminate\Support\Carbon::parse($maintenance['updated_at'])->timezone('Asia/Dhaka')->format('d M Y, h:i A') }} (ঢাকা)</dd>
                </div>
            @endif
        </dl>
    </x-filament::section>
</x-filament-panels::page>
