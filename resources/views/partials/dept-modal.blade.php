<div id="deptModal" class="modal">
    <form id="deptForm" method="POST" class="card space-y-3">
        @csrf
        <input type="hidden" name="_method" id="d_method" value="POST">
        <h3 id="d_title" class="h2"></h3>
        <div class="grid grid-cols-3 gap-3">
            <div><label class="label">№</label><input type="number" min="1" max="999" name="number" id="d_number" required class="input"></div>
            <div class="col-span-2"><label class="label">{{ __('app.department') }}</label><input name="name" id="d_name" required maxlength="150" class="input"></div>
        </div>
        <div class="grid grid-cols-2 gap-3">
            @foreach(['quota_professor' => 'professor', 'quota_dotsent' => 'dotsent', 'quota_katta' => 'katta_oqituvchi', 'quota_assistent' => 'assistent'] as $field => $pos)
                <div><label class="label">{{ __('app.pos.'.$pos) }}</label><input type="number" step="0.25" min="0" name="{{ $field }}" id="d_{{ $field }}" required class="input"></div>
            @endforeach
        </div>
        <div><label class="label">{{ __('app.color') }}</label><input type="color" name="color" id="d_color" class="h-10 w-20 rounded-lg"></div>
        <div class="flex items-center justify-between gap-2 pt-2">
            <div id="d_delWrap"><button type="submit" form="deptDelete" class="btn btn-danger" onclick="return confirm('{{ __('app.confirm_delete') }}')">{{ __('app.delete') }}</button></div>
            <div class="flex gap-2"><button type="button" onclick="closeModal('deptModal')" class="btn">{{ __('app.cancel') }}</button><button class="btn btn-primary">{{ __('app.save') }}</button></div>
        </div>
    </form>
    <form id="deptDelete" method="POST" class="hidden">@csrf @method('DELETE')</form>
</div>
@push('scripts')
<script>
    const deptStore = @json(route('departments.store'));
    const deptTitles = @json(['add' => __('app.add_department'), 'edit' => __('app.edit')]);
    function openDept(d) {
        const f = document.getElementById('deptForm');
        f.action = d ? d.url : deptStore;
        document.getElementById('d_method').value = d ? 'PUT' : 'POST';
        document.getElementById('d_title').textContent = d ? deptTitles.edit : deptTitles.add;
        const v = d || {number: '', name: '', color: '#4B32E0', quota_professor: 0, quota_dotsent: 0, quota_katta: 0, quota_assistent: 0};
        for (const k of ['number','name','color','quota_professor','quota_dotsent','quota_katta','quota_assistent']) document.getElementById('d_' + k).value = v[k];
        document.getElementById('d_delWrap').style.display = d ? '' : 'none';
        if (d) document.getElementById('deptDelete').action = d.delete;
        openModal('deptModal');
    }
</script>
@endpush
