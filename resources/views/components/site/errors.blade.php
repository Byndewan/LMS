{{-- Validation errors for the new pages. --}}
@if ($errors->any())
    <div {{ $attributes->merge(['class' => 'rounded-2xl border-2 border-danger bg-danger-soft px-4 py-3 font-bold text-danger-ink']) }} role="alert">
        @if ($errors->count() === 1)
            <p>{{ $errors->first() }}</p>
        @else
            <ul class="list-disc pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif
    </div>
@endif
