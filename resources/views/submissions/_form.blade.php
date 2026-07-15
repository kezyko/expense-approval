@php $s = $submission ?? null; @endphp

<div class="mb-3">
    <label class="form-label">Kategori <span class="text-danger">*</span></label>
    <select name="category_id" class="form-select @error('category_id') is-invalid @enderror" required>
        <option value="">— Pilih Kategori —</option>
        @foreach($categories as $cat)
            <option value="{{ $cat->id }}" @selected(old('category_id', $s?->category_id) == $cat->id)>
                {{ $cat->name }}{{ $cat->is_po_product ? ' (PO Produk → Direktur)' : '' }}
            </option>
        @endforeach
    </select>
    @error('category_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>

<div class="row">
    <div class="col-md-6 mb-3">
        <label class="form-label">Tanggal Pengajuan <span class="text-danger">*</span></label>
        <input type="date" name="submission_date"
               value="{{ old('submission_date', optional($s?->submission_date)->format('Y-m-d') ?? now()->format('Y-m-d')) }}"
               class="form-control @error('submission_date') is-invalid @enderror" required>
        @error('submission_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">Nilai Pengajuan (Rp) <span class="text-danger">*</span></label>
        <input type="number" name="amount" min="1" step="1"
               value="{{ old('amount', $s?->amount) }}"
               class="form-control @error('amount') is-invalid @enderror" required>
        @error('amount')<div class="invalid-feedback">{{ $message }}</div>@enderror
        <div class="form-text">≤ 5jt: SPV · 5–10jt: SPV→Manager · >10jt: +Direktur · PO: Direktur</div>
    </div>
</div>

<div class="mb-3">
    <label class="form-label">Deskripsi <span class="text-danger">*</span></label>
    <textarea name="description" rows="4"
              class="form-control @error('description') is-invalid @enderror" required
              placeholder="Jelaskan keperluan pengajuan...">{{ old('description', $s?->description) }}</textarea>
    @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>

<div class="mb-3">
    <label class="form-label">Lampiran (PDF / JPG / PNG, max 5 MB)</label>
    <input type="file" name="attachment" accept=".pdf,.jpg,.jpeg,.png"
           class="form-control @error('attachment') is-invalid @enderror">
    @error('attachment')<div class="invalid-feedback">{{ $message }}</div>@enderror
    @if($s?->attachment_path)
        <div class="form-text">File saat ini: {{ $s->attachment_original_name }}</div>
    @endif
</div>
