{{-- Moj Veterinar line-art silhouettes (own artwork). Usage: @include('brand.animal', ['type' => 'dog', 'class' => 'mv-animal']) --}}
@php($type = $type ?? 'dog')
<svg viewBox="0 0 240 160" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false" @if(!empty($class)) class="{{ $class }}" @endif>
@switch($type)
    @case('cat')
        <path d="M60 80Q62 70 76 70H126Q136 70 142 64L148 54V36L157 26L166 36Q172 35 178 36L187 26V42Q194 48 193 56Q191 62 184 64L168 66Q162 68 160 76V102Q160 112 157 118V136Q157 140 153 140H141Q137 140 137 136V120H98L94 136Q94 140 90 140H76Q72 140 72 136V112Q58 102 58 92Q58 84 60 80Z"/>
        <path d="M60 94Q34 98 31 78Q29 62 42 58"/>
        <path d="M187 58L206 53M186 62L205 64"/>
        <circle cx="176" cy="46" r="2.6" fill="currentColor" stroke="none"/>
        <circle cx="191" cy="53" r="2.6" fill="currentColor" stroke="none"/>
        @break
    @case('cow')
        <path d="M46 70Q44 58 58 58H146Q160 58 166 64L176 56L184 46L198 52Q205 60 204 70Q203 82 192 82H182Q176 82 174 76L170 86V112L166 116V138Q166 142 162 142H152Q148 142 148 138V118H134Q132 130 122 128Q112 126 112 116V116H102V138Q102 142 98 142H88Q84 142 84 138V116Q70 114 62 108L56 138Q56 142 52 142H46"/>
        <path d="M46 70L40 74V106"/>
        <path d="M38 106Q34 112 38 120Q44 116 40 106"/>
        <path d="M186 48Q184 36 194 32M198 52L212 46L206 58"/>
        <circle cx="193" cy="62" r="2.6" fill="currentColor" stroke="none"/>
        <circle cx="198" cy="76" r="2" fill="currentColor" stroke="none"/>
        <path d="M80 70Q92 66 96 78Q92 90 82 86Q76 78 80 70ZM118 80Q130 76 134 88Q128 98 120 94"/>
        @break
    @case('horse')
        <path d="M54 72Q54 62 68 62H132Q142 62 148 56L158 34L162 24L172 28L178 36Q186 38 196 46Q206 54 208 66Q208 74 200 74H190Q186 74 184 70L170 66Q164 72 164 82L160 108V138Q160 142 156 142H148Q144 142 144 138V114L132 116H98L90 118V138Q90 142 86 142H78Q74 142 74 138V118Q62 108 58 94Q54 84 54 72Z"/>
        <path d="M158 34Q146 40 140 54M154 30Q138 36 132 54M150 40Q138 50 136 62"/>
        <path d="M108 118V140M130 118V140" stroke-width="2.2" opacity=".7"/>
        <path d="M54 76Q36 84 32 108Q30 122 38 130"/>
        <circle cx="182" cy="48" r="2.6" fill="currentColor" stroke="none"/>
        <circle cx="203" cy="66" r="2" fill="currentColor" stroke="none"/>
        @break
    @case('sheep')
        <path d="M70 76Q58 72 58 60Q58 46 74 46Q80 36 94 40Q104 30 118 38Q132 32 142 44Q158 42 160 58Q166 66 158 76Q164 90 152 96Q150 108 136 108H88Q74 108 72 96Q60 92 62 82Q62 78 70 76Z"/>
        <path d="M156 62Q168 54 180 58Q192 62 190 76Q188 88 176 90L164 92Q156 90 156 78"/>
        <path d="M160 58Q148 56 146 66Q152 70 158 68"/>
        <path d="M92 108V138M110 108V138M132 108V138M150 108V138"/>
        <circle cx="176" cy="68" r="2.6" fill="currentColor" stroke="none"/>
        @break
    @case('hen')
        <path d="M60 60Q44 52 36 34Q52 36 64 46Q60 30 70 20Q78 40 82 50Q90 44 104 44Q128 42 142 58Q152 52 160 56Q166 48 164 40Q164 32 172 32Q180 32 180 40Q184 36 188 42Q186 48 180 52L176 56L192 62L176 68Q174 78 164 82Q168 98 154 112Q138 126 112 126Q84 126 72 106Q60 88 60 60Z"/>
        <path d="M168 33Q165 22 172 25Q174 17 179 25Q186 22 183 33"/>
        <path d="M178 70Q177 78 181 80" />
        <path d="M104 126L102 144M96 144H110M126 124L128 144M120 144H134"/>
        <path d="M86 70Q100 62 118 74Q116 92 98 92Q84 88 86 70Z"/>
        <circle cx="171" cy="46" r="2.4" fill="currentColor" stroke="none"/>
        @break
    @default
        <path d="M56 76Q56 66 70 66H128Q138 66 144 60L154 42L160 34Q166 28 174 30L192 34Q202 36 208 48Q210 56 202 58L186 60Q176 62 174 72L168 96Q166 106 162 112V138Q162 142 158 142H146Q142 142 142 138V118L128 118H94L86 120V138Q86 142 82 142H70Q66 142 66 138V114Q54 104 52 92Q52 82 56 76Z"/>
        <path d="M172 36Q158 42 160 62Q168 66 174 56"/>
        <path d="M58 80Q42 72 38 52"/>
        <circle cx="188" cy="44" r="2.6" fill="currentColor" stroke="none"/>
        <circle cx="205" cy="50" r="3.4" fill="currentColor" stroke="none"/>
@endswitch
    <path d="M24 146H216" stroke-width="2" stroke-dasharray="2 8" opacity=".6"/>
</svg>
