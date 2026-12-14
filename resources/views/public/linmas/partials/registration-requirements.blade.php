<div>
    <label for="tanggal_lahir" class="mb-2 block text-sm font-bold text-slate-700">Tanggal lahir <span class="text-rose-600">*</span></label>
    <input
        id="tanggal_lahir"
        name="tanggal_lahir"
        type="date"
        value="{{ old('tanggal_lahir') }}"
        max="{{ today()->subYears(18)->toDateString() }}"
        required
        autocomplete="bday"
        aria-invalid="{{ $errors->has('tanggal_lahir') ? 'true' : 'false' }}"
        class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm focus:border-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-100"
    >
    <p class="mt-1 text-xs text-slate-500">Usia minimal 18 tahun. Tidak ada batas maksimum usia.</p>
    @error('tanggal_lahir')
        <p role="alert" class="mt-2 text-sm text-rose-700">{{ $message }}</p>
    @enderror
</div>

<fieldset class="space-y-3 rounded-xl border border-slate-200 p-4">
    <legend class="px-1 text-sm font-bold text-slate-700">Pernyataan wajib</legend>
    <label for="sehat_jasmani" class="flex items-start gap-3 text-sm leading-6 text-slate-700">
        <input
            id="sehat_jasmani"
            name="sehat_jasmani"
            type="checkbox"
            value="1"
            @checked(old('sehat_jasmani'))
            required
            aria-invalid="{{ $errors->has('sehat_jasmani') ? 'true' : 'false' }}"
            class="mt-1 h-4 w-4 rounded border-slate-300 text-emerald-700 focus:ring-emerald-600"
        >
        <span>Saya menyatakan sehat jasmani untuk menjalankan tugas Linmas.</span>
    </label>
    @error('sehat_jasmani')
        <p role="alert" class="text-sm text-rose-700">{{ $message }}</p>
    @enderror

    <label for="siap_bertugas" class="flex items-start gap-3 text-sm leading-6 text-slate-700">
        <input
            id="siap_bertugas"
            name="siap_bertugas"
            type="checkbox"
            value="1"
            @checked(old('siap_bertugas'))
            required
            aria-invalid="{{ $errors->has('siap_bertugas') ? 'true' : 'false' }}"
            class="mt-1 h-4 w-4 rounded border-slate-300 text-emerald-700 focus:ring-emerald-600"
        >
        <span>Saya siap bertugas dalam kegiatan operasional, ronda/pengamanan, dan mengikuti arahan sesuai wilayah tugas.</span>
    </label>
    @error('siap_bertugas')
        <p role="alert" class="text-sm text-rose-700">{{ $message }}</p>
    @enderror
</fieldset>
