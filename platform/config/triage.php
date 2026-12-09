<?php

return [
    'enabled' => true,
    'provider' => env('TRIAGE_PROVIDER', 'openai'),
    'model' => env('TRIAGE_MODEL', 'gpt-4o-mini'),
    'max_tokens' => 500,
    'temperature' => 0.1,
    'timeout' => 10,
    'fallback_enabled' => true,
    'red_flags' => [
        'GDV' => [
            'species' => ['CANINE'],
            'keywords' => ['napuhnuti stomak', 'neuspješne povraćanja', 'bezuje', 'slabost', 'povraćanje pjene', 'bol u trbuhu'],
            'urgency' => 'emergency',
            'message' => 'Sumnja na zavrtanje želuca (GDV). Ovo je životno ugrožavajuće stanje. Pozovite hitnu veterinsku službu NEODGODLJIVO.',
        ],
        'ANAPHYLAXIS' => [
            'species' => ['CANINE', 'FELINE'],
            'keywords' => ['otek lica', 'otek grla', 'teško disanje', 'pucanje', 'kolaps', 'svrbenje', 'križe'],
            'urgency' => 'emergency',
            'message' => 'Sumnja na anafilaktični šok. Potrebna je NEODGODLJIVA veterinarska intervencija.',
        ],
        'DYSPNEA' => [
            'species' => ['CANINE', 'FELINE'],
            'keywords' => ['teško disanje', 'otvorena usta', 'plave usne', 'plava sluznica', 'dahanje s naporom', 'ortopnoja'],
            'urgency' => 'emergency',
            'message' => 'Teško disanje (disneja). Hitno posjetite najbližu veterinarsku ordinaciju.',
        ],
        'URINARY_BLOCKAGE' => [
            'species' => ['FELINE'],
            'keywords' => ['ne može urinirati', 'čežnja za uriniranjem', 'malo urina', 'bol pri uriniranju', 'lizanje genitalija', 'vrištanje'],
            'urgency' => 'emergency',
            'message' => 'Mogući urinarni zator kod mačke. Ovo je hitan slučaj - potrebna intervencija u roku 1-2 sata.',
        ],
        'DYSTOCIA' => [
            'species' => ['CANINE', 'FELINE', 'BOVINE', 'EQUINE'],
            'keywords' => ['teški porod', 'dugotrajan porod', 'plod u kanalu', 'materijalna slabost', 'krvavanje', 'bez ploda'],
            'urgency' => 'emergency',
            'message' => 'Sumnja na distociju (teški porod). Hitno kontaktirajte veterinara.',
        ],
        'TOXICITY' => [
            'species' => ['CANINE', 'FELINE'],
            'keywords' => ['otrov', 'pojede', 'čokolada', 'ksilitol', 'grožđe', 'luk', 'lijekovi', 'otrov za glodavce'],
            'urgency' => 'emergency',
            'message' => 'Moguća toksičnost. Pozovite veterinara ili toksikološki centar.',
        ],
        'TRAUMA' => [
            'species' => ['CANINE', 'FELINE', 'EQUINE'],
            'keywords' => ['udarac', 'pao', 'saobraćajna', 'ranjavanje', 'krvarenje', 'lom', 'šlag'],
            'urgency' => 'emergency',
            'message' => 'Travmatska povreda. Hitno posjetite veterinarsku hitnu službu.',
        ],
        'SEIZURE' => [
            'species' => ['CANINE', 'FELINE'],
            'keywords' => ['napadaj', 'drhtanje', 'svijest', 'penjenje', 'nekontrolirano uriniranje'],
            'urgency' => 'urgent',
            'message' => 'Epileptični napadaj. Ako traje duže od 5 minuta ili se ponavlja - hitno na veterinara.',
        ],
        'EYE_EMERGENCY' => [
            'species' => ['CANINE', 'FELINE', 'EQUINE'],
            'keywords' => ['oko', 'izljeva', 'crvenilo', 'mračnina', 'udarac u oko', 'ne vidi'],
            'urgency' => 'urgent',
            'message' => 'Hitno stanje oka. Potrebna veterinarska pomoć u kratkom roku.',
        ],
    ],
    'output_schema' => [
        'type' => 'object',
        'properties' => [
            'category' => ['type' => 'string', 'enum' => ['emergency', 'urgent', 'soon', 'routine']],
            'urgency' => ['type' => 'string', 'enum' => ['emergency', 'urgent', 'soon', 'routine']],
            'duration_range' => ['type' => 'string', 'pattern' => '^\\d+-\\d+ (min|h|days?)$'],
            'specialty' => ['type' => 'string'],
            'reasoning' => ['type' => 'string'],
            'confidence' => ['type' => 'number', 'minimum' => 0, 'maximum' => 1],
            'red_flags' => ['type' => 'array', 'items' => ['type' => 'string']],
        ],
        'required' => ['category', 'urgency', 'duration_range', 'specialty', 'reasoning', 'confidence'],
    ],
];
