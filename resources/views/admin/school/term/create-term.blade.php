@extends('layouts.admin.layout')

@section('content')
<div class="py-6 px-4">
    @php
        $new_term = $new_term ?? null;
        $termOptions = collect($terms ?? [])->mapWithKeys(fn ($term) => [$term => $term])->all();
        $yearOptions = collect($years ?? [])->mapWithKeys(fn ($year) => [$year->id => $year->name])->all();
    @endphp

    <div class="ds-page-head mb-4">
        <h1 class="ds-page-head-title">{{ $new_term ? 'Update Academic Term' : 'Add Academic Term' }}</h1>
    </div>

    @include('partials.message')

    @if ($errors->any())
        <div class="mb-4 p-3 bg-red-100 text-red-700 rounded">
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <x-card padding="lg" shadow="md" class="max-w-xl">
        <form action="{{ $new_term ? route('admin.academic-term.update', $new_term->id) : route('admin.academic-term.store') }}" method="POST" data-term-form data-year-url="{{ route('admin.academic-term.create') }}">
            @csrf
            @if ($new_term !== null)
                @method('PATCH')
            @endif

            @if ($new_term === null)
                <x-form-group
                    label="Academic year"
                    name="academic_year_id"
                    type="select"
                    :options="$yearOptions"
                    :value="old('academic_year_id', $yr)"
                    :error="$errors?->first('academic_year_id') ?: null"
                />
            @endif

            @if ($termOptions === [])
                <p class="text-sm" data-testid="all-terms-added">This year already has all three terms. Edit a term from the list to change it.</p>
            @else
                <x-form-group
                    label="Name"
                    name="name"
                    type="select"
                    :options="$termOptions"
                    :value="old('name', $new_term?->name ?? array_key_first($termOptions))"
                    :error="$errors?->first('name') ?: null"
                />
            @endif

            <x-form-group
                label="Starts On"
                name="starts_on"
                type="date"
                :value="old('starts_on', optional($new_term)->starts_on?->format('Y-m-d'))"
                :error="$errors?->first('starts_on') ?: null"
            />

            <x-form-group
                label="Ends On"
                name="ends_on"
                type="date"
                :value="old('ends_on', optional($new_term)->ends_on?->format('Y-m-d'))"
                :error="$errors?->first('ends_on') ?: null"
            />

            <div class="mt-6 flex justify-end">
                <x-button type="submit" variant="primary">
                    {{ $new_term ? 'Update Term' : 'Save Academic Term' }}
                </x-button>
            </div>
        </form>
    </x-card>
</div>
@if ($new_term === null)
<script>
    // Choosing another year reloads the form with that year's free term names, so the top-bar year switch is not needed.
    (function () {
        var form = document.querySelector('[data-term-form]');
        var year = form && form.querySelector('select[name="academic_year_id"]');
        if (!year) { return; }
        year.addEventListener('change', function () {
            window.location.href = form.dataset.yearUrl + '?year=' + encodeURIComponent(year.value);
        });
    })();
</script>
@endif
@endsection
