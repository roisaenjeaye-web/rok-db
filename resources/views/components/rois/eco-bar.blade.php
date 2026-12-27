@props(['active' => ''])
@php
    $isOwnerAdmin = auth()->check() && method_exists(auth()->user(), 'isAdmin') && auth()->user()->isAdmin();
    $links = $isOwnerAdmin ? [
        ['key' => 'command',    'label' => 'Command Center', 'url' => 'http://31.58.231.46:8082/command',  'ext' => false],
        ['key' => 'eco',        'label' => 'Eco Hub',        'url' => '/eco',                              'ext' => false],
        ['key' => 'general',    'label' => 'Rois General',   'url' => '/general',                          'ext' => false],
        ['key' => 'stok',       'label' => 'Stok RoK',       'url' => '/stok',                             'ext' => false],
        ['key' => 'admin',      'label' => 'Admin',          'url' => '/admin',                            'ext' => false],
        ['key' => 'operations', 'label' => 'Operations V3',  'url' => '/operations',                       'ext' => false],
        ['key' => 'rois-os',    'label' => 'rois-os',        'url' => 'http://31.58.231.46:8082/dashboard','ext' => false],
        ['key' => 'email-aja',  'label' => 'email-aja ↗',    'url' => 'https://email-aja.vercel.app',      'ext' => true],
        ['key' => 'calc',       'label' => 'CalcPro',        'url' => '/calc/',                            'ext' => false],
        ['key' => 'developer',  'label' => 'Developer',      'url' => '/developer',                        'ext' => false],
        ['key' => 'help',       'label' => 'Help',           'url' => '/help',                             'ext' => false],
    ] : [
        ['key' => 'stok',       'label' => 'Stok RoK',       'url' => '/stok',                             'ext' => false],
        ['key' => 'kalkulator', 'label' => 'Kalkulator',     'url' => '/kalkulator',                       'ext' => false],
        ['key' => 'riwayat',    'label' => 'Riwayat',        'url' => '/riwayat',                          'ext' => false],
        ['key' => 'akun',       'label' => 'Akun Farm',      'url' => '/akun',                             'ext' => false],
        ['key' => 'jadwal',     'label' => 'Jadwal',         'url' => '/jadwal',                           'ext' => false],
        ['key' => 'help',       'label' => 'Help',           'url' => '/help',                             'ext' => false],
    ];
@endphp
<script>(function(){try{var el=document.documentElement,t=localStorage.getItem('rois_theme');t=(t==='light'||t==='dark')?t:'dark';el.classList.toggle('dark',t==='dark');el.dataset.theme=t;el.dataset.bsTheme=t;}catch(e){}})();</script>
<nav class="rois-global-bar" aria-label="{{ $isOwnerAdmin ? 'Navigasi Ekosistem ROIS' : 'Navigasi Operasional RoK' }}">
    <div class="rois-global-bar-inner">
        <a href="{{ $isOwnerAdmin ? '/eco' : '/stok' }}" class="rois-global-brand">
            <span class="rois-global-brand-dot">◈</span>
            <span>{{ $isOwnerAdmin ? 'ROIS' : 'RoK Joki' }}</span>
        </a>
        <div class="rois-global-nav">
            @foreach($links as $lnk)
                <a href="{{ $lnk['url'] }}"
                   class="rois-global-link {{ $active === $lnk['key'] ? 'active' : '' }}"
                   @if($lnk['ext']) target="_blank" rel="noopener" @endif>{{ $lnk['label'] }}</a>
            @endforeach
        </div>
        <button type="button"
                class="rois-global-theme-btn"
                onclick="(function(){var el=document.documentElement,d=!el.classList.contains('dark'),t=d?'dark':'light';el.classList.toggle('dark',d);el.dataset.theme=t;el.dataset.bsTheme=t;try{localStorage.setItem('rois_theme',t);}catch(e){}})()"
                aria-label="Ganti Tema Terang atau Gelap">◐ Tema</button>
    </div>
</nav>
