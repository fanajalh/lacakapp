@extends('layouts.app')

@section('title', $document['title'] . ' | Lacak.app')
@section('meta_description', \Illuminate\Support\Str::limit(strip_tags($document['content']), 155))

@section('content')
<div class="w-full bg-white border-b border-slate-300 px-4 sm:px-6 lg:px-8">
    <div class="max-w-[1360px] mx-auto border-x border-slate-300 bg-white">
        <div aria-hidden="true" class="grid grid-cols-6 h-1.5 w-full">
            <span class="bg-slate-300"></span><span class="bg-[#0084f4]"></span><span class="bg-pink-400"></span><span class="bg-violet-400"></span><span class="bg-[#16a34a]"></span><span class="bg-amber-400"></span>
        </div>

        <div class="px-6 sm:px-10 py-6 border-b border-slate-300 bg-[#fafbfc] flex flex-wrap items-center justify-between gap-3">
            <div>
                <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs text-[#64748b] mb-2">
                    <a href="{{ route('home') }}" class="hover:text-[#0084f4]">Beranda</a>
                    <span>&rsaquo;</span>
                    <span class="font-bold text-[#0f172a]">{{ $document['title'] }}</span>
                </nav>
                <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-[#0f172a]">{{ $document['title'] }}</h1>
                @if(!empty($document['updated_at']))
                    <p class="text-xs text-[#64748b] mt-1">
                        Terakhir diperbarui: {{ \Illuminate\Support\Carbon::parse($document['updated_at'])->format('d M Y, H:i') }} WIB
                    </p>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
                <a href="{{ route('public.legal.privacy') }}"
                    class="border px-3 py-1.5 transition {{ $document['key'] === \App\Models\SiteSetting::KEY_PRIVACY ? 'border-[#0f172a] bg-[#0f172a] text-white' : 'border-slate-300 bg-white text-[#475569] hover:border-[#0084f4] hover:text-[#0084f4]' }}">
                    Kebijakan Privasi
                </a>
                <a href="{{ route('public.legal.terms') }}"
                    class="border px-3 py-1.5 transition {{ $document['key'] === \App\Models\SiteSetting::KEY_TERMS ? 'border-[#0f172a] bg-[#0f172a] text-white' : 'border-slate-300 bg-white text-[#475569] hover:border-[#0084f4] hover:text-[#0084f4]' }}">
                    Syarat &amp; Ketentuan
                </a>
            </div>
        </div>

        <article class="p-6 sm:p-10 lg:p-12 max-w-4xl space-y-5 text-sm sm:text-base text-[#334155] leading-relaxed">
            @foreach(preg_split('/\r\n\r\n|\n\n/', trim($document['content'])) as $block)
                @php $trimmed = trim($block); @endphp
                @if($trimmed !== '')
                    <p class="whitespace-pre-line">{{ $trimmed }}</p>
                @endif
            @endforeach
        </article>
    </div>
</div>
@endsection
