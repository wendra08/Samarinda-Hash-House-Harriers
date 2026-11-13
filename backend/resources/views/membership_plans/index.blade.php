@extends('layouts.app')

@php
    $initialForm = [
        'key' => old('key', ''),
        'name' => old('name', ''),
        'description' => old('description', ''),
        'price' => old('price') !== null ? (int) old('price') : '',
        'base_event_price' => old('base_event_price') !== null ? (int) old('base_event_price') : '',
        'discount_percentage' => old('discount_percentage') !== null ? (int) old('discount_percentage') : '',
        'reference_event_count' => old('reference_event_count') !== null ? (int) old('reference_event_count') : 53,
        'duration' => old('duration', 12),
        'duration_unit' => old('duration_unit', 'months'),
        'sort_order' => old('sort_order', $nextSortOrder),
        'is_active' => old('is_active') !== null ? (bool) old('is_active') : true,
    ];

    $emptyForm = $initialForm;
    $emptyForm['key'] = '';
    $emptyForm['name'] = '';
    $emptyForm['description'] = '';
    $emptyForm['price'] = '';
    $emptyForm['base_event_price'] = '';
    $emptyForm['discount_percentage'] = '';
    $emptyForm['reference_event_count'] = 53;
    $emptyForm['duration'] = 12;
    $emptyForm['duration_unit'] = 'months';
    $emptyForm['sort_order'] = $nextSortOrder;
    $emptyForm['is_active'] = true;

    $formConfig = [
        'storeUrl' => route('admin.membership-plans.store'),
        'updateUrlTemplate' => route('admin.membership-plans.update', ['id' => '__ID__']),
        'destroyUrlTemplate' => route('admin.membership-plans.destroy', ['id' => '__ID__']),
        'initialMode' => old('editing_id') ? 'edit' : 'create',
        'initialEditingId' => old('editing_id') ? (int) old('editing_id') : null,
        'initialForm' => $initialForm,
        'emptyForm' => $emptyForm,
    ];
@endphp

@section('breadcrumb')
    @include('includes.breadcrumb', ['items' => [
        ['label' => 'Dashboard', 'url' => route('admin.dashboard')],
        ['label' => 'Memberships', 'url' => route('admin.memberships.index')],
        ['label' => 'Kelola Paket Membership'],
    ]])
@endsection

@section('title', 'Kelola Paket Membership')
@section('subtitle', 'Kelola nama, harga, durasi, dan status paket membership')

@section('content')
<livewire:admin-list module="membership-plans" />
@endsection

@push('scripts')
<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('planForm', (config) => ({
            storeUrl: config.storeUrl,
            updateUrlTemplate: config.updateUrlTemplate,
            destroyUrlTemplate: config.destroyUrlTemplate,

            mode: config.initialMode,
            editingId: config.initialEditingId,
            deleteId: null,
            saving: false,
            keyAuto: config.initialMode === 'create',

            form: { ...config.initialForm },

            get isEdit() {
                return this.mode === 'edit';
            },

            get actionUrl() {
                return this.isEdit
                    ? this.updateUrlTemplate.replace('__ID__', this.editingId)
                    : this.storeUrl;
            },

            get deleteUrl() {
                return this.destroyUrlTemplate.replace('__ID__', this.deleteId);
            },

            get calculatedEventCount() {
                const dur = Number(this.form.duration) || 0;
                if (dur <= 0) return 0;
                if (this.form.duration_unit === 'years') {
                    return Math.round(dur * 53);
                }
                if (this.form.duration_unit === 'months') {
                    if (dur === 12) return 53;
                    if (dur === 6) return 26;
                    return Math.max(1, Math.round(dur * 52 / 12));
                }
                if (this.form.duration_unit === 'days') {
                    return Math.max(1, Math.round(dur / 7));
                }
                return 0;
            },

            get calculatedFinalPrice() {
                const base = Number(this.form.base_event_price) || 0;
                const disc = Number(this.form.discount_percentage) || 0;
                const ref = this.calculatedEventCount;
                return Math.round(base * (100 - disc) / 100) * ref;
            },

            get effectiveEventPrice() {
                const base = Number(this.form.base_event_price) || 0;
                const disc = Number(this.form.discount_percentage) || 0;
                return Math.round(base * (100 - disc) / 100);
            },

            get pricePreview() {
                const full = this.calculatedFinalPrice;
                if (full === 0) return 'Rp 0';
                return 'Rp ' + full.toLocaleString('id-ID');
            },

            onCalculationInput() {
                this.form.reference_event_count = this.calculatedEventCount;
                this.form.price = this.calculatedFinalPrice;
            },

            applyCalculatedPrice() {
                this.form.reference_event_count = this.calculatedEventCount;
                this.form.price = this.calculatedFinalPrice;
            },

            slugify(text) {
                return String(text).toLowerCase().trim()
                    .normalize('NFD').replace(/[\u0300-\u036f]/g, '')
                    .replace(/[^a-z0-9\s_-]/g, '')
                    .replace(/[\s-]+/g, '_')
                    .replace(/^_+|_+$/g, '');
            },

            onNameInput(event) {
                this.form.name = event.target.value;
                if (this.keyAuto) {
                    this.form.key = this.slugify(this.form.name);
                }
            },

            onKeyInput(event) {
                this.form.key = event.target.value;
                this.keyAuto = false;
            },

            generateKey() {
                this.form.key = this.slugify(this.form.name);
                this.keyAuto = true;
            },

            adjustSort(step) {
                this.form.sort_order = Math.max(0, (Number(this.form.sort_order) || 0) + step);
            },

            startEdit(plan) {
                this.mode = 'edit';
                this.editingId = plan.id;
                this.keyAuto = false;
                this.saving = false;
                this.form = {
                    key: plan.key,
                    name: plan.name,
                    description: plan.description || '',
                    price: plan.price ?? '',
                    base_event_price: plan.base_event_price ?? '',
                    discount_percentage: plan.discount_percentage ?? '',
                    reference_event_count: plan.reference_event_count ?? '',
                    duration: plan.duration,
                    duration_unit: plan.duration_unit,
                    sort_order: plan.sort_order ?? 0,
                    is_active: plan.is_active,
                };
                this.form.reference_event_count = this.calculatedEventCount;
                if (this.calculatedFinalPrice > 0) {
                    this.form.price = this.calculatedFinalPrice;
                }
                this.$nextTick(() => {
                    document.getElementById('plan-form-card')?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                });
            },

            resetForm() {
                this.mode = 'create';
                this.editingId = null;
                this.deleteId = null;
                this.saving = false;
                this.keyAuto = true;
                this.form = { ...config.emptyForm };
            },

            destroyPlan(plan) {
                this.deleteId = plan.id;
                if (window.confirm('Hapus plan "' + plan.name + '"?')) {
                    const form = this.$refs.deleteForm;
                    form.action = this.deleteUrl;
                    form.submit();
                } else {
                    this.deleteId = null;
                }
            },
        }));
    });
</script>

@if (session('success') || session('error'))
<script>
    document.addEventListener('DOMContentLoaded', function () {
        setTimeout(function () {
            var success = @js(session('success'));
            var error = @js(session('error'));

            var removeInlineAlert = function (type, message) {
                document.querySelectorAll('.alert-' + type + ' .alert-desc').forEach(function (el) {
                    if (el.textContent.trim() === message) {
                        var alertEl = el.closest('.alert');
                        if (alertEl) alertEl.remove();
                    }
                });
            };

            if (success && window.showToast) {
                window.showToast('success', 'Berhasil', success);
                removeInlineAlert('success', success);
            }
            if (error && window.showToast) {
                window.showToast('error', 'Gagal', error);
                removeInlineAlert('error', error);
            }
        }, 300);
    });
</script>
@endif
@endpush
