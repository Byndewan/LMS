@extends('admin.admin_dashboard')

@section('admin')
<div class="page-content">
    <div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
        <div class="ps-3">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 p-0">
                    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}"><i class="bx bx-home-alt"></i></a></li>
                    <li class="breadcrumb-item active" aria-current="page">Monitor XP</li>
                </ol>
            </nav>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <h5 class="mb-1">XP minggu ini (sejak {{ $weekStart->locale('id')->translatedFormat('l, d M Y') }})</h5>
            <p class="text-muted mb-3">
                Ditandai <span class="badge bg-warning text-dark">Periksa</span> jika siswa mencapai batas harian ({{ $cap }} XP) pada
                {{ config('gamification.monitor.cap_days') }} hari atau lebih, atau mendapat lebih dari {{ config('gamification.monitor.burst_events') }} XP event dalam satu jam.
                XP yang dibatalkan langsung hilang dari leaderboard.
            </p>
            <div class="table-responsive">
                <table class="table table-striped table-bordered align-middle">
                    <thead>
                        <tr><th>#</th><th>Siswa</th><th>XP minggu ini</th><th>Event</th><th>Hari capai batas</th><th>Event terbanyak / jam</th><th></th></tr>
                    </thead>
                    <tbody>
                    @forelse ($rows as $i => $row)
                        <tr>
                            <td>{{ $i + 1 }}</td>
                            <td>{{ $row->name }}<br><small class="text-muted">{{ $row->email }}</small></td>
                            <td><strong>{{ number_format($row->week_xp) }}</strong></td>
                            <td>{{ $row->events }}</td>
                            <td>{{ $row->cap_days }}</td>
                            <td>{{ $row->burst }}</td>
                            <td class="text-nowrap">
                                @if ($row->flagged)<span class="badge bg-warning text-dark me-2">Periksa</span>@endif
                                <a href="{{ route('admin.xp.user', $row->user_id) }}" class="btn btn-sm btn-outline-primary">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted">Belum ada XP minggu ini.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
