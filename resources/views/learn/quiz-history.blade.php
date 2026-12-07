{{-- Student: quiz results (F5). --}}
@extends('layouts.learn')

@section('title', 'Riwayat quiz')
@section('topbar') @include('learn.partials.page') @endsection

@section('content')
<div class="mx-auto flex max-w-2xl flex-col gap-6">
    <h1 class="text-3xl font-black">Riwayat quiz</h1>
    @if ($results->isEmpty())
        <x-site.empty title="Belum ada quiz" icon="trophy">Quiz muncul di jalur belajar setelah pelajaran unitnya selesai.</x-site.empty>
    @else
        <ul class="card flex flex-col divide-y-2 divide-line px-5">
            @foreach ($results as $r)
                @php $passed = $r->score >= ($r->course?->pass_mark ?: 75); @endphp
                <li class="flex items-center gap-4 py-4">
                    <span @class(['flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl text-lg font-black', 'bg-success text-white' => $passed, 'bg-danger-soft text-danger-ink' => ! $passed])>{{ $r->score }}</span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-black">{{ $r->section ? 'Quiz unit: '.$r->section->section_title : 'Quiz akhir' }}</p>
                        <p class="truncate text-sm font-bold text-ink-muted">{{ $r->course?->course_name }} · {{ $r->created_at?->locale('id')->translatedFormat('d M Y, H:i') }}</p>
                    </div>
                    <x-ui.pill :tone="$passed ? 'success' : 'danger'">{{ $passed ? 'Lulus' : 'Belum lulus' }}</x-ui.pill>
                </li>
            @endforeach
        </ul>
        <x-site.pagination :paginator="$results" />
    @endif
</div>
@endsection

@section('aside') @include('learn.partials.aside') @endsection
