@switch($name ?? '')
    @case('crest')
        <svg viewBox="0 0 36 36" fill="none" xmlns="http://www.w3.org/2000/svg" class="{{ $class ?? '' }}" aria-hidden="true">
            <path d="M18 3L31 8.2V17.4C31 24.9 25.4 30.7 18 33C10.6 30.7 5 24.9 5 17.4V8.2L18 3Z" fill="#121826" stroke="#d4a853" stroke-width="2"/>
            <path d="M18 7.5L27 11.1V17.1C27 22.3 23.1 26.5 18 28.3C12.9 26.5 9 22.3 9 17.1V11.1L18 7.5Z" fill="#1c273e" stroke="rgba(212,168,83,0.45)" stroke-width="1"/>
            <path d="M18 11L21.4 17.6L18 24.2L14.6 17.6L18 11Z" fill="#d4a853"/>
            <path d="M18 13.6L19.7 17.6L18 21.6L16.3 17.6L18 13.6Z" fill="#f7e2a8"/>
        </svg>
        @break

    @case('food')
        <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" class="rok-res-ico {{ $class ?? '' }}" aria-hidden="true">
            <path d="M12 20V5" stroke="#2dd4a8" stroke-width="1.8" stroke-linecap="round"/>
            <path d="M12 10C9 10 6.5 8 6.5 5C9.5 5 12 7 12 10Z" fill="rgba(45,212,168,0.28)" stroke="#2dd4a8" stroke-width="1.4"/>
            <path d="M12 14C15 14 17.5 12 17.5 9C14.5 9 12 11 12 14Z" fill="rgba(45,212,168,0.28)" stroke="#2dd4a8" stroke-width="1.4"/>
            <path d="M12 16C9.2 16 7 14.3 7 11.7C9.8 11.7 12 13.4 12 16Z" fill="rgba(45,212,168,0.2)" stroke="#2dd4a8" stroke-width="1.3"/>
        </svg>
        @break

    @case('wood')
        <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" class="rok-res-ico {{ $class ?? '' }}" aria-hidden="true">
            <path d="M5 17L15 7L19 11L9 21L5 17Z" fill="rgba(198,144,92,0.22)" stroke="#d99a62" stroke-width="1.6" stroke-linejoin="round"/>
            <circle cx="17" cy="9" r="3" fill="#182133" stroke="#d99a62" stroke-width="1.5"/>
            <circle cx="17" cy="9" r="1" fill="#d99a62"/>
            <path d="M8 14L11 17" stroke="#d99a62" stroke-width="1.4" stroke-linecap="round"/>
        </svg>
        @break

    @case('stone')
        <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" class="rok-res-ico {{ $class ?? '' }}" aria-hidden="true">
            <path d="M4 16L8 7L15 5L20 12L17 19H7L4 16Z" fill="rgba(148,163,184,0.22)" stroke="#a3b3c9" stroke-width="1.6" stroke-linejoin="round"/>
            <path d="M8 7L12 13L20 12" stroke="#cbd5e1" stroke-width="1.2" stroke-linejoin="round" opacity="0.7"/>
            <path d="M12 13L11 19" stroke="#cbd5e1" stroke-width="1.2" opacity="0.5"/>
        </svg>
        @break

    @case('gold')
        <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" class="rok-res-ico {{ $class ?? '' }}" aria-hidden="true">
            <path d="M12 3L20 12L12 21L4 12L12 3Z" fill="rgba(212,168,83,0.22)" stroke="#d4a853" stroke-width="1.6" stroke-linejoin="round"/>
            <path d="M12 7L16.2 12L12 17L7.8 12L12 7Z" fill="rgba(244,211,139,0.35)" stroke="#f2cf84" stroke-width="1.1"/>
        </svg>
        @break

    @case('empty-radar')
        <svg viewBox="0 0 120 120" fill="none" xmlns="http://www.w3.org/2000/svg" class="rok-empty-svg" aria-hidden="true">
            <circle cx="60" cy="60" r="46" stroke="#243047" stroke-width="1.5" stroke-dasharray="5 5"/>
            <circle cx="60" cy="60" r="32" stroke="#334466" stroke-width="1.5"/>
            <circle cx="60" cy="60" r="16" stroke="rgba(212,168,83,0.5)" stroke-width="1.5"/>
            <path d="M60 60L92 36" stroke="#d4a853" stroke-width="2" stroke-linecap="round"/>
            <circle cx="60" cy="60" r="4.5" fill="#d4a853"/>
            <circle cx="84" cy="42" r="3.5" fill="#2dd4a8"/>
            <circle cx="38" cy="74" r="3" fill="#60a5fa" opacity="0.7"/>
        </svg>
        @break

    @case('empty-citadel')
        <svg viewBox="0 0 120 120" fill="none" xmlns="http://www.w3.org/2000/svg" class="rok-empty-svg" aria-hidden="true">
            <path d="M22 92H98" stroke="#334466" stroke-width="2" stroke-linecap="round"/>
            <path d="M36 92V48L48 40V54H72V40L84 48V92" fill="#182133" stroke="#d4a853" stroke-width="1.8" stroke-linejoin="round"/>
            <path d="M52 92V70C52 65.6 55.6 62 60 62C64.4 62 68 65.6 68 70V92" fill="#0b0f17" stroke="rgba(212,168,83,0.65)" stroke-width="1.5"/>
            <path d="M60 22L68 34L60 46L52 34L60 22Z" fill="rgba(212,168,83,0.2)" stroke="#d4a853" stroke-width="1.5"/>
            <circle cx="60" cy="34" r="2.5" fill="#f5d285"/>
        </svg>
        @break

    @case('empty-ledger')
        <svg viewBox="0 0 120 120" fill="none" xmlns="http://www.w3.org/2000/svg" class="rok-empty-svg" aria-hidden="true">
            <rect x="28" y="20" width="64" height="80" rx="10" fill="#182133" stroke="#334466" stroke-width="1.8"/>
            <path d="M42 40H78" stroke="#d4a853" stroke-width="2.2" stroke-linecap="round"/>
            <path d="M42 54H70" stroke="#60a5fa" stroke-width="2" stroke-linecap="round" opacity="0.65"/>
            <path d="M42 68H64" stroke="#8b9bb4" stroke-width="2" stroke-linecap="round" opacity="0.5"/>
            <circle cx="80" cy="78" r="14" fill="#121826" stroke="#2dd4a8" stroke-width="1.8"/>
            <path d="M74 78L78 82L86 74" stroke="#2dd4a8" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
        @break

    @case('empty-vault')
        <svg viewBox="0 0 120 120" fill="none" xmlns="http://www.w3.org/2000/svg" class="rok-empty-svg" aria-hidden="true">
            <rect x="24" y="28" width="72" height="64" rx="12" fill="#182133" stroke="#d4a853" stroke-width="1.8"/>
            <circle cx="60" cy="60" r="18" fill="#0b0f17" stroke="#334466" stroke-width="2"/>
            <circle cx="60" cy="60" r="7" fill="rgba(212,168,83,0.22)" stroke="#d4a853" stroke-width="1.8"/>
            <path d="M60 42V49M60 71V78M42 60H49M71 60H78" stroke="#d4a853" stroke-width="1.8" stroke-linecap="round"/>
        </svg>
        @break
@endswitch
