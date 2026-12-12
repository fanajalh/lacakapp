@props([
    'name' => 'password',
    'id' => null,
    'value' => '',
    'placeholder' => 'Masukkan kata sandi',
    'required' => false,
    'minlength' => null,
    'maxlength' => null,
    'autocomplete' => 'current-password',
    'inputClass' => 'w-full border border-slate-300 bg-white px-3.5 py-2.5 pr-11 text-sm text-[#0f172a] focus:border-[#0084f4] focus:ring-2 focus:ring-[#0084f4]/20 focus:outline-none',
])

<div x-data="{ show: false }" {{ $attributes->merge(['class' => 'relative']) }}>
    <input
        @if($id) id="{{ $id }}" @endif
        :type="show ? 'text' : 'password'"
        name="{{ $name }}"
        @if($value !== '' && $value !== null) value="{{ $value }}" @endif
        placeholder="{{ $placeholder }}"
        autocomplete="{{ $autocomplete }}"
        @if($required) required @endif
        @if($minlength) minlength="{{ $minlength }}" @endif
        @if($maxlength) maxlength="{{ $maxlength }}" @endif
        class="{{ $inputClass }}"
    >
    <button
        type="button"
        @click="show = !show"
        :aria-label="show ? 'Sembunyikan kata sandi' : 'Lihat kata sandi'"
        :title="show ? 'Sembunyikan kata sandi' : 'Lihat kata sandi'"
        class="absolute inset-y-0 right-0 px-3 inline-flex items-center justify-center text-[#64748b] hover:text-[#0084f4] focus:outline-none cursor-pointer"
    >
        <svg x-show="!show" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/>
            <circle cx="12" cy="12" r="3"/>
        </svg>
        <svg x-show="show" x-cloak class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49"/>
            <path d="M14.084 14.158a3 3 0 0 1-4.242-4.242"/>
            <path d="M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143"/>
            <path d="m2 2 20 20"/>
        </svg>
    </button>
</div>
