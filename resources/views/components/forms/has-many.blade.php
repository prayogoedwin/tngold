@props([
'label' => '',
'name' => '',
'options' => [],
'currentValue' => [],
'required' => false,
'error' => false,
])

@php
$oldItems = old($name, $currentValue ?? []);
@endphp

<div x-data="{
        items: @js($oldItems),
        modal: false,
        editingIndex: null,
        ObjectData: @js($options ?? []),
        form: {
            id: '',
            name: '',
        },
        resetForm() {
            this.form = {
                id: '',
                name: '',
            };
        },
        openCreate() {
            this.editingIndex = null;
            this.resetForm();
            this.modal = true;
        },
        openEdit(index) {
            this.editingIndex = index;
            this.form = { ...this.items[index] };
            this.modal = true;
        },
        selectRuang() {
            const data = this.ObjectData[this.form.id];
            if (!data) {
                this.form.name = '';
                return;
            }
            this.form.name = data;
        },
        save() {
            if (!this.form.id) {
                alert('Silakan pilih {{ $label }}.');
                return;
            }
            const item = { ...this.form };
            if (this.editingIndex !== null) {
                this.items.splice(this.editingIndex, 1, item);
            } else {
                this.items.push(item);
            }
            this.modal = false;
        },
        remove(index) {
            if (confirm('Hapus {{ strtolower($label) }} ini?')) {
                this.items.splice(index, 1);
            }
        },
    }"
    class="mb-6 {{ $attributes->get('class', '') }}">
    {{-- Header --}}
    <div class="flex items-center justify-between mb-3">
        <label class="font-medium text-gray-700 dark:text-gray-300">
            {{ $label }}
            @if ($required)
            <span class="text-red-500">*</span>
            @endif
        </label>

        <button
            type="button"
            @click="openCreate()"
            class="px-3 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm">
            + Tambah {{ $label }}
        </button>
    </div>

    {{-- Table --}}
    <div class="overflow-x-auto border rounded-lg dark:border-gray-700">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 dark:bg-gray-700">
                <tr>
                    <th class="p-3 text-left">{{ $label }}</th>
                    <th class="p-3 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <template x-for="(item, index) in items" :key="index">
                    <tr class="border-t dark:border-gray-700">
                        <input type="hidden"
                            :name="`{{ $name }}[${index}][id]`"
                            :value="item.id">

                        <td class="p-3">
                            <span x-text="item.name"></span>
                        </td>

                        <td class="p-3 text-center whitespace-nowrap">
                            <button type="button" @click="openEdit(index)" class="text-blue-600 mr-2">
                                Edit
                            </button>
                            <button type="button" @click="remove(index)" class="text-red-600">
                                Hapus
                            </button>
                        </td>
                    </tr>
                </template>

                <tr x-show="items.length === 0">
                    <td colspan="2" class="p-5 text-center text-gray-500">
                        Belum ada {{ strtolower($label) }}.
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    {{-- Modal --}}
    <div
        x-show="modal"
        x-cloak
        @keydown.escape.window="modal = false"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
        <div
            @click.outside="modal = false"
            class="bg-white dark:bg-gray-800 rounded-xl shadow-xl w-full max-w-lg p-6">
            <h3
                class="text-lg font-semibold mb-5 text-gray-800 dark:text-gray-100"
                x-text="editingIndex !== null ? 'Edit {{ $label }}' : 'Tambah {{ $label }}'"></h3>

            {{-- Pilih Ruang --}}
            <div class="mb-4">
                <label class="block text-sm mb-1 text-gray-700 dark:text-gray-300">
                    Pilih {{ $label }}
                </label>

                <select
                    x-model="form.id"
                    @change="selectRuang()"
                    class="w-full px-4 py-2 rounded-lg border bg-gray-50 dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                    <option value="">Pilih {{ $label }}</option>

                    @foreach ($options as $key => $val)
                    <option value="{{ $key }}">{{ $val }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Modal Actions --}}
            <div class="flex justify-end gap-3 mt-6">
                <button
                    type="button"
                    @click="modal = false"
                    class="px-4 py-2 bg-gray-200 dark:bg-gray-600 rounded-lg">
                    Batal
                </button>

                <button
                    type="button"
                    @click="save()"
                    class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg">
                    Simpan
                </button>
            </div>
        </div>
    </div>

    @error($name)
    <span class="text-red-500 text-sm">{{ $message }}</span>
    @enderror
</div>