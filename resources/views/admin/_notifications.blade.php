@php
    $notifTotal = collect($notifTabs)->sum('count');
    $notifFirst = array_key_first($notifTabs);
@endphp
@if($notifTabs)
<div class="admin-notif" data-notif>
    <button type="button" class="admin-notif-btn" data-notif-toggle aria-expanded="false" aria-controls="admin-notif-panel"
            aria-label="Notifikasi{{ $notifTotal ? ' ('.$notifTotal.' belum dibaca)' : '' }}">
        <i data-lucide="bell" class="i"></i>
        @if($notifTotal)
            <span class="admin-notif-badge">{{ $notifTotal > 99 ? '99+' : $notifTotal }}</span>
        @endif
    </button>

    <div class="admin-notif-panel" id="admin-notif-panel" data-notif-panel hidden>
        <div class="admin-notif-head">
            <strong>Notifikasi</strong>
            @if($notifTotal)
                <form method="post" action="{{ route('admin.notifications.readAll') }}">
                    @csrf @method('patch')
                    <button type="submit" class="admin-notif-readall">Tandai semua dibaca</button>
                </form>
            @endif
        </div>

        <div class="admin-notif-tabs" role="tablist" aria-label="Jenis notifikasi">
            @foreach($notifTabs as $key => $tab)
                <button type="button" role="tab" id="notif-tab-{{ $key }}" aria-controls="notif-panel-{{ $key }}"
                        aria-selected="{{ $key === $notifFirst ? 'true' : 'false' }}"
                        class="admin-notif-tab {{ $key === $notifFirst ? 'is-active' : '' }}" data-notif-tab="{{ $key }}">
                    <i data-lucide="{{ $tab['icon'] }}" class="i"></i>{{ $tab['label'] }} <span>{{ $tab['count'] }}</span>
                </button>
            @endforeach
        </div>

        @foreach($notifTabs as $key => $tab)
            <div class="admin-notif-list" id="notif-panel-{{ $key }}" role="tabpanel" aria-labelledby="notif-tab-{{ $key }}"
                 data-notif-content="{{ $key }}" @if($key !== $notifFirst) hidden @endif>
                @forelse($tab['items'] as $item)
                    <form method="post" action="{{ $item['readUrl'] }}">
                        @csrf @method('patch')
                        <button type="submit" class="admin-notif-item">
                            <span class="admin-notif-ico"><i data-lucide="{{ $item['icon'] }}" class="i"></i></span>
                            <span class="admin-notif-copy">
                                <strong>{{ $item['title'] }}</strong>
                                <small>{{ $item['text'] }}</small>
                                <time>{{ $item['time']->diffForHumans() }}</time>
                            </span>
                        </button>
                    </form>
                @empty
                    <p class="admin-notif-empty"><i data-lucide="bell-off" class="i"></i> Tidak ada notifikasi baru.</p>
                @endforelse
                @if($tab['count'] > count($tab['items']))
                    <a class="admin-notif-more" href="{{ $tab['moreUrl'] }}">
                        Lihat semua {{ $tab['label'] }} <i data-lucide="arrow-right" class="i"></i>
                    </a>
                @endif
            </div>
        @endforeach
    </div>
</div>
@endif
