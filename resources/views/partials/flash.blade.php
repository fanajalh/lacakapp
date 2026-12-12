@if(session('success'))
    <div class="border border-slate-300 border-l-4 border-l-[#16a34a] bg-white px-4 py-3 text-xs sm:text-sm text-[#0f172a] flex items-center gap-2.5">
        <i data-lucide="check" class="h-4 w-4 text-[#16a34a] shrink-0"></i>
        <span>{{ session('success') }}</span>
    </div>
@endif

@if(session('warning'))
    <div class="border border-slate-300 border-l-4 border-l-amber-500 bg-white px-4 py-3 text-xs sm:text-sm text-[#0f172a] flex items-center gap-2.5">
        <i data-lucide="alert-triangle" class="h-4 w-4 text-amber-500 shrink-0"></i>
        <span>{{ session('warning') }}</span>
    </div>
@endif

@if(session('error'))
    <div class="border border-slate-300 border-l-4 border-l-[#be123c] bg-white px-4 py-3 text-xs sm:text-sm text-[#be123c] flex items-center gap-2.5">
        <i data-lucide="x-circle" class="h-4 w-4 text-[#be123c] shrink-0"></i>
        <span>{{ session('error') }}</span>
    </div>
@endif

@if($errors->any())
    <div class="border border-slate-300 border-l-4 border-l-[#be123c] bg-white px-4 py-3 text-xs sm:text-sm text-[#be123c]">
        <p class="font-bold mb-1">Periksa kembali input Anda:</p>
        <ul class="list-disc pl-5 space-y-0.5">
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif
