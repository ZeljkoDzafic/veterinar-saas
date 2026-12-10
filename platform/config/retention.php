<?php

/**
 * Retention pregled dokumenata (documents:retention-review, App\Domain\Documents\RetentionPolicyService).
 *
 * `apply` određuje da li SCHEDULER pokreće komandu sa --apply. Zadano FALSE: dnevni prolaz samo
 * broji (dry-run) dok vlasnik/DPO ne potvrdi retention raspored. Čak i sa `apply=true` komanda
 * NIKAD ne briše dokument ni objekat u storage-u: samo označi "spreman za fizičko uklanjanje" i
 * upiše audit događaj; stvarno uklanjanje je ručan, odobren ops proces.
 *
 * Rokovi čuvanja po državi (medicinska, fiskalna dokumentacija) su NEPOTVRĐENI i ne nalaze se u kodu.
 */
return [
    'apply' => (bool) env('RETENTION_APPLY', false),
];
