<div class="grid grid-cols-1 gap-4 sm:grid-cols-3 mb-4">
    <x-cube::group name="name" :label="label_case('name')" required>
        <x-cube::input type="text" name="name" :value="old('name', optional($data)->name ?? '')" :placeholder="label_case('name')" required />
    </x-cube::group>

    <x-cube::group name="slug" :label="label_case('slug')">
        <x-cube::input type="text" name="slug" :value="old('slug', optional($data)->slug ?? '')" :placeholder="label_case('slug')" />
    </x-cube::group>

    <x-cube::group name="status" :label="label_case('status')" required>
        <x-cube::select name="status" required>
            <option value="">-- {{ __('Select Status') }} --</option>
            <option value="1" {{ old('status', optional($data)->status ?? 1) == 1 ? 'selected' : '' }}>{{ __('Published') }}</option>
            <option value="0" {{ old('status', optional($data)->status ?? 1) == 0 ? 'selected' : '' }}>{{ __('Unpublished') }}</option>
            <option value="2" {{ old('status', optional($data)->status ?? 1) == 2 ? 'selected' : '' }}>{{ __('Draft') }}</option>
        </x-cube::select>
    </x-cube::group>
</div>

<div class="mb-4">
    <x-cube::group name="note" :label="label_case('note')">
        <x-cube::textarea name="note" rows="4" :placeholder="label_case('note')">{{ old('note', optional($data)->note ?? '') }}</x-cube::textarea>
    </x-cube::group>
</div>
