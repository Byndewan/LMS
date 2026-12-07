@extends('admin.admin_dashboard')

@section('admin')
<div class="page-content">
    <div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
        <div class="ps-3">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 p-0">
                    <li class="breadcrumb-item"><a href="{{ route('admin.xp.monitor') }}">Monitor XP</a></li>
                    <li class="breadcrumb-item active" aria-current="page">{{ $user->name }}</li>
                </ol>
            </nav>
        </div>
        <div class="ms-auto">
            <form method="POST" action="{{ route('admin.xp.revoke.week', $user->id) }}" onsubmit="return confirm('Batalkan semua XP minggu ini untuk siswa ini?')">
                @csrf
                <button type="submit" class="btn btn-danger">Batalkan semua XP minggu ini</button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <h5 class="mb-3">{{ $user->name }} · total {{ number_format($user->xp_total) }} XP · streak {{ $user->current_streak }} hari</h5>
            <div class="table-responsive">
                <table class="table table-striped table-bordered align-middle">
                    <thead><tr><th>Waktu</th><th>Hari</th><th>Sumber</th><th>XP</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($events as $e)
                        <tr @class(['text-muted' => $e->revoked_at])>
                            <td>{{ $e->created_at }}</td>
                            <td>{{ $e->awarded_on?->toDateString() }}</td>
                            <td>{{ $e->label() }} <small class="text-muted">#{{ $e->source_id }}</small></td>
                            <td>{{ $e->xp }}</td>
                            <td>{{ $e->revoked_at ? 'Dibatalkan '.$e->revoked_at : 'Aktif' }}</td>
                            <td>
                                @unless ($e->revoked_at)
                                    <form method="POST" action="{{ route('admin.xp.revoke', $e->id) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Batalkan</button>
                                    </form>
                                @endunless
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted">Belum ada XP.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            {{ $events->links('pagination::bootstrap-5') }}
        </div>
    </div>
</div>
@endsection
