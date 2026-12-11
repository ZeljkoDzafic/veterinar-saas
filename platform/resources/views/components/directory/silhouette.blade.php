@props(["kind" => "dog"])
<svg viewBox="0 0 200 200" fill="none" stroke="currentColor" stroke-width="4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="dir-sil">
@if($kind === 'cat')
    <path d="M60 78 54 40l32 22q14-4 28 0l32-22-6 38q14 20 4 46-12 38-44 38t-44-38q-10-26 4-46Z"/>
    <circle cx="82" cy="104" r="4" fill="currentColor"/><circle cx="118" cy="104" r="4" fill="currentColor"/>
    <path d="m96 120 4 4 4-4M100 124v8M84 128l-22 4M84 134l-20 10M116 128l22 4M116 134l20 10"/>
@elseif($kind === 'cow')
    <path d="M52 84 28 66m120 18 24-18M66 62q34-18 68 0l8 40q2 44-42 62-44-18-42-62Z"/>
    <circle cx="82" cy="98" r="4" fill="currentColor"/><circle cx="118" cy="98" r="4" fill="currentColor"/>
    <path d="M76 132q24 18 48 0"/><circle cx="90" cy="144" r="3" fill="currentColor"/><circle cx="110" cy="144" r="3" fill="currentColor"/>
@else
    <path d="M62 64Q100 42 138 64Q152 100 142 136Q132 170 100 172Q68 170 58 136Q48 100 62 64Z"/>
    <path d="M62 66Q36 62 32 102Q30 132 50 146M138 66Q164 62 168 102Q170 132 150 146"/>
    <circle cx="82" cy="106" r="4" fill="currentColor"/><circle cx="118" cy="106" r="4" fill="currentColor"/>
    <ellipse cx="100" cy="130" rx="11" ry="8" fill="currentColor"/><path d="M100 138v8M90 150q10 8 20 0"/>
@endif
</svg>
