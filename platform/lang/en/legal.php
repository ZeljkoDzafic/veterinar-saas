<?php

// STROJNI PRIJEVOD (machine translation) iz srpskog originala; nije pravno pregledan. Mjerodavan je pravni pregled srpskog teksta [ČEKA PRAVNI PREGLED].

return [
    'banner_title' => 'Draft document, not legally reviewed',
    'banner_text' => 'This text is a working draft and must not be treated as a final legal document. Parts marked :pending await a lawyer.',
    'nav_label' => 'Legal information',
    'nav' => [
        'terms' => 'Terms of use',
        'privacy' => 'Privacy policy',
        'cookies' => 'Cookie policy',
        'dpa' => 'Data processing',
        'imprint' => 'Legal information',
        'request' => 'Data request',
    ],
    'footer_label' => 'Legal',
    'languages' => 'Languages',
    'version_line' => 'Document version: :version (draft). Updated: :date.',
    'register_accept' => 'I accept the :terms and confirm that I have read the :privacy.',
    'register_accept_terms' => 'terms of use',
    'register_accept_privacy' => 'privacy policy',
    'register_required' => 'To continue you must accept the terms of use and the privacy policy.',
    'register_version' => 'Document version: :version.',
    'admin_warning' => 'The legal texts are a draft and have not been legally reviewed (LEGAL_REVIEWED=false). Do not launch publicly until a lawyer approves the texts.',
    'processors' => [
        'head' => ['Name', 'Purpose', 'Data categories', 'Processing location', 'Role'],
        'type_processor' => 'Sub-processor',
        'type_authority' => 'Recipient by law (public authority)',
        'none' => 'No additional services are enabled.',
        'note' => 'This list is generated from the services that are actually enabled and configured in this installation; disabled channels and providers are not listed. Processing locations are assumptions to be confirmed before publication and attached to the processing agreement :pending',
    ],
    'cookies' => [
        'head' => ['Name', 'Purpose', 'Duration', 'Type'],
        'session' => [
            'purpose' => 'Keeps you signed in (staff, owner) and remembers the display language.',
            'type' => 'Strictly necessary (session)',
        ],
        'xsrf' => [
            'purpose' => 'Protects forms from forged requests (CSRF).',
            'type' => 'Strictly necessary (security)',
        ],
        'theme' => [
            'purpose' => 'Remembers a light or dark theme choice in the browser. It is not sent to the server.',
            'type' => 'Functional (local storage)',
        ],
        'pwa' => [
            'purpose' => 'Offline app cache (PWA). Private content is cleared on sign-out.',
            'type' => 'Needed for offline use (local storage)',
        ],
        'lang' => [
            'purpose' => 'Remembers the selected language.',
            'type' => 'Functional',
        ],
    ],
    'company' => [
        'name' => 'Name',
        'address' => 'Address',
        'id_number' => 'Company ID (JIB)',
        'vat_number' => 'VAT number',
        'registration' => 'Registration',
        'representative' => 'Responsible person',
        'email' => 'E-mail',
        'phone' => 'Phone',
        'privacy_email' => 'Data protection and requests contact',
    ],
    'request' => [
        'kind' => 'Type of request',
        'kinds' => [
            'access' => 'Access to my data',
            'rectification' => 'Rectification',
            'erasure' => 'Erasure',
            'objection' => 'Objection to processing',
            'other' => 'Other',
        ],
        'name' => 'Full name',
        'contact' => 'E-mail for the reply',
        'details' => 'Describe your request (no health data and no passwords)',
        'submit' => 'Send request',
        'sent' => 'Your request has been sent. The reply will arrive at the e-mail address you gave.',
        'no_email' => 'The contact address for requests is not configured yet (LEGAL_PRIVACY_EMAIL). Until then, contact the person named on the Legal information page :pending',
    ],
    'inventory' => [
        'head' => ['Data category', 'Purpose', 'Legal basis', 'Retention'],
        'rows' => [
            [
                'Owner: name, phone, e-mail, address, farm details',
                'Providing the practice service, appointments, notifications',
                'Performance of a contract; the basis for each purpose is confirmed by a lawyer :pending',
                'While the practice keeps the record; on an erasure request the account is anonymised after :grace days, while records and invoices stay with the practice as required by law :pending',
            ],
            [
                'Animal: species, breed, microchip, vaccinations, results, prescriptions, withdrawal periods, clinical record',
                'Animal health record (practice)',
                'Performance of a contract, the practice\'s legal obligations :pending',
                'Set by veterinary law :pending',
            ],
            [
                'Owner consents (e.g. sharing a record between practices)',
                'Proof of consent and its term',
                'Owner consent',
                'Until expiry or withdrawal; the consent record is kept as proof :pending',
            ],
            [
                'Marketing consents (birthday greeting, recall) with text version and time',
                'Practice marketing, only with consent',
                'Consent',
                'Until withdrawal; the withdrawal record is kept as proof :pending',
            ],
            [
                'Linked messaging channels (Telegram, Viber, WhatsApp ID, phone number), push device tokens',
                'Sign-in codes and appointment reminders',
                'Consent per channel / performance of a contract',
                'Until the channel is unlinked or the account deleted; the linking token is valid for :link_minutes min',
            ],
            [
                'One-time sign-in codes',
                'Owner sign-in',
                'Performance of a contract, legitimate interest (security) :pending',
                'Short; the code is hashed, expires and has limited attempts',
            ],
            [
                'Access log (audit) with time, user and action; never anamnesis or tokens',
                'Security and proof of access',
                'Legitimate interest, legal obligations :pending',
                'Period not defined in code :pending',
            ],
            [
                'Practice staff account: name, e-mail, roles, second factor (e-mail code, optional TOTP)',
                'Access to the practice panel',
                'Performance of a contract with the practice, legitimate interest (security)',
                'Duration of the contract; afterwards :pending',
            ],
            [
                'Public facility profile in the directory (name, address, contact, hours); emergency-flow location coordinates are not stored',
                'Public directory of veterinary facilities',
                'Legitimate interest :pending',
                'Until correction or removal; removal hides the profile immediately',
            ],
            [
                'Public pet profile (QR): name, species, breed, colour, microchip, owner name and city, phone',
                'Finding a lost pet',
                'Owner consent :pending',
                'While the token is valid; a lost-pet report is public for :lost_days days',
            ],
            [
                'Owner account deletion/export requests (row without personal data)',
                'Proof the request was handled',
                'Legal obligation / legitimate interest :pending',
                ':row_days days after execution',
            ],
            [
                'E-mail quota counters (no recipients or content)',
                'Running the e-mail provider rotation',
                'Legitimate interest',
                '400 days (default setting)',
            ],
        ],
    ],
    'sub' => [
        'hetzner' => [
            'name' => 'Hetzner Online GmbH',
            'purpose' => 'Server and database hosting',
            'data' => 'All application data',
            'location' => 'Germany or Finland (depends on the deployment region) [VERIFY location]',
        ],
        'cloudflare' => [
            'name' => 'Cloudflare, Inc.',
            'purpose' => 'DNS, proxy and traffic protection',
            'data' => 'IP address, technical traffic data',
            'location' => 'Global network, USA [VERIFY location]',
        ],
        'brevo' => [
            'name' => 'Brevo (Sendinblue SAS)',
            'purpose' => 'E-mail delivery (sign-in codes, notifications)',
            'data' => 'E-mail address, message content',
            'location' => 'France, EU [VERIFY location]',
        ],
        'resend' => [
            'name' => 'Resend, Inc.',
            'purpose' => 'E-mail delivery',
            'data' => 'E-mail address, message content',
            'location' => 'USA (EU region possible) [VERIFY location]',
        ],
        'mailjet' => [
            'name' => 'Mailjet (Sinch)',
            'purpose' => 'E-mail delivery',
            'data' => 'E-mail address, message content',
            'location' => 'France, EU [VERIFY location]',
        ],
        'sendpulse' => [
            'name' => 'SendPulse',
            'purpose' => 'E-mail delivery',
            'data' => 'E-mail address, message content',
            'location' => 'Not confirmed [VERIFY location]',
        ],
        'mailtrap' => [
            'name' => 'Mailtrap',
            'purpose' => 'E-mail delivery (production account)',
            'data' => 'E-mail address, message content',
            'location' => 'Not confirmed [VERIFY location]',
        ],
        'smtp_other' => [
            'name' => 'SMTP provider (configured in the environment)',
            'purpose' => 'E-mail delivery',
            'data' => 'E-mail address, message content',
            'location' => 'Depends on the provider [VERIFY location]',
        ],
        'telegram' => [
            'name' => 'Telegram Messenger',
            'purpose' => 'Messages through the Telegram bot (only with a linked account)',
            'data' => 'Telegram ID, message content',
            'location' => 'Several regions [VERIFY location]',
        ],
        'viber' => [
            'name' => 'Viber Media S.à r.l. (Rakuten)',
            'purpose' => 'Messages through the Viber account (only with a linked account)',
            'data' => 'Viber ID, message content',
            'location' => 'Luxembourg, Japan [VERIFY location]',
        ],
        'whatsapp' => [
            'name' => 'Meta Platforms (WhatsApp Business)',
            'purpose' => 'WhatsApp messages (approved templates)',
            'data' => 'Phone number, message content',
            'location' => 'Ireland, USA [VERIFY location]',
        ],
        'infobip' => [
            'name' => 'Infobip',
            'purpose' => 'SMS messages',
            'data' => 'Phone number, message text',
            'location' => 'Not confirmed [VERIFY location]',
        ],
        'fcm' => [
            'name' => 'Google (Firebase Cloud Messaging)',
            'purpose' => 'Push notifications in the mobile app',
            'data' => 'Device token, notification title and text',
            'location' => 'USA, global [VERIFY location]',
        ],
        'anthropic' => [
            'name' => 'Anthropic, PBC',
            'purpose' => 'AI draft note (only if the practice enabled it)',
            'data' => 'Dictation or note text the user submits',
            'location' => 'USA [VERIFY location]',
        ],
        'payments' => [
            'name' => 'Payment provider (configured in the environment)',
            'purpose' => 'Card payments (deposits, packages)',
            'data' => 'Amount, order reference',
            'location' => 'Not confirmed [VERIFY location]',
        ],
        'fiscal_fbi' => [
            'name' => 'Tax Administration of FBiH (fiscalisation)',
            'purpose' => 'Receives fiscal receipts by law',
            'data' => 'Receipt data (neutral line-item names)',
            'location' => 'BiH',
        ],
        'fiscal_rs' => [
            'name' => 'Tax Administration of Republika Srpska (fiscalisation)',
            'purpose' => 'Receives fiscal receipts by law',
            'data' => 'Receipt data (neutral line-item names)',
            'location' => 'BiH',
        ],
        'fiscal_serbia' => [
            'name' => 'Tax Administration of Serbia (fiscalisation)',
            'purpose' => 'Receives fiscal receipts by law',
            'data' => 'Receipt data (neutral line-item names)',
            'location' => 'Serbia',
        ],
        'fiscal_mk' => [
            'name' => 'Public Revenue Office of North Macedonia (fiscalisation)',
            'purpose' => 'Receives fiscal receipts by law',
            'data' => 'Receipt data (neutral line-item names)',
            'location' => 'North Macedonia',
        ],
    ],
    'pages' => [
        'terms' => [
            'title' => 'Terms of use',
            'lead' => 'Terms for using the Moj Veterinar platform (practices, animal owners, public directory). Working draft; clauses marked :pending are written and confirmed by a lawyer.',
            'sections' => [
                [
                    'h' => '1. Who we are and what we offer',
                    'p' => [
                        'The platform is published by :company (details on the Legal information page). Moj Veterinar is software for veterinary practices (clinical record, appointments, invoices), a portal for animal owners and a public directory of veterinary facilities.',
                        'The platform is not a provider of veterinary services and does not give diagnoses. Clinical decisions are made by a licensed veterinarian.',
                    ],
                ],
                [
                    'h' => '2. Account and sign-in',
                    'p' => [
                        'Practice staff sign in at /practice with a second factor (e-mail code, optionally TOTP). Animal owners sign in with a one-time code delivered over the first available channel (Telegram, Viber, WhatsApp, SMS or e-mail; only channels that are enabled) and may set a password. Keep your credentials safe; you are responsible for activity on your account.',
                    ],
                ],
                [
                    'h' => '3. Practices (business users)',
                    'p' => [
                        'The practice is the controller of its clients\' and patients\' data and is responsible for lawful processing, accurate records, informing owners and professional liability. The platform acts as processor in that relationship; see Data processing. :pending',
                    ],
                ],
                [
                    'h' => '4. Appointments and cancellation',
                    'p' => [
                        'Appointment rules are set by the practice. An owner can cancel through the portal at least :cancel_hours h before the start (platform setting; a practice may add further rules).',
                    ],
                ],
                [
                    'h' => '5. Deposits, packages and payments',
                    'p' => [
                        'Deposits and service packages exist only if the practice has enabled them. Payment terms, refunds, consumer rights and fiscal receipts depend on the practice and applicable law. :pending',
                    ],
                ],
                [
                    'h' => '6. Public directory',
                    'p' => [
                        'The directory contains publicly available business data of facilities. A profile that the facility has not claimed is marked as unconfirmed. A facility can claim the profile or request correction or removal (see the Privacy policy, directory section).',
                    ],
                ],
                [
                    'h' => '7. Emergencies',
                    'p' => [
                        'The platform is not an emergency service. In an emergency call the nearest practice immediately; the phone number is shown before any booking step.',
                    ],
                ],
                [
                    'h' => '8. AI features',
                    'p' => [
                        'AI draft notes are off by default and available only to practices that enable them. A draft is not a diagnosis and its content is confirmed by the veterinarian.',
                    ],
                ],
                [
                    'h' => '9. Prohibited use',
                    'p' => [
                        'Unauthorised access, circumventing protections, entering other people\'s data without authority, sending unsolicited messages and any use contrary to law are prohibited.',
                    ],
                ],
                [
                    'h' => '10. Prices and subscription for practices',
                    'p' => [
                        'Prices, trial period, cancellation and refunds for practices are set by contract or offer. :pending',
                    ],
                ],
                [
                    'h' => '11. Liability and limits',
                    'p' => [
                        'Limits of liability, service availability and responsibility for fiscal and other errors are settled by a lawyer. :pending',
                    ],
                ],
                [
                    'h' => '12. Changes to the terms',
                    'p' => [
                        'We may change the terms; the current version is :version. We notify users of material changes. :pending',
                    ],
                ],
                [
                    'h' => '13. Governing law and jurisdiction',
                    'p' => [
                        'Governing law, competent court and consumer rules are determined with a lawyer. :pending',
                    ],
                ],
                [
                    'h' => '14. Contact',
                    'p' => [
                        'The publisher\'s details and contact are on the Legal information page.',
                    ],
                ],
            ],
        ],
        'privacy' => [
            'title' => 'Privacy policy',
            'lead' => 'How Moj Veterinar processes personal data of animal owners, practice staff and visitors. Working draft; clauses marked :pending are confirmed by a lawyer.',
            'sections' => [
                [
                    'h' => '1. Controller and processor',
                    'p' => [
                        'For owner and animal data in a practice\'s record, the practice is the controller and :company is the processor acting on the practice\'s instructions.',
                        'For staff accounts, security logs, subscription billing, the public directory (unclaimed profiles) and the owner portal (account), :company is the controller. The role boundary for the portal and directory awaits a lawyer. :pending',
                        'Data protection contact: :email.',
                    ],
                ],
                [
                    'h' => '2. What data we process',
                    'p' => [
                        'The table lists categories, purpose, legal basis and retention. Bases and periods are proposals awaiting a lawyer.',
                    ],
                    'block' => 'inventory',
                ],
                [
                    'h' => '3. Purposes and legal bases',
                    'p' => [
                        'Purposes are providing the practice service, sign-in and security, appointment reminders, billing, the public directory and, with consent, marketing. The legal basis per purpose is in the table. :pending',
                        'As an assumption for the lawyer we name the new Law on Personal Data Protection of BiH (Official Gazette of BiH 12/25), aligned with the GDPR :verify. It is not confirmed whether it replaces the earlier law :pending',
                    ],
                ],
                [
                    'h' => '4. Animal health data and special categories',
                    'p' => [
                        'An animal\'s clinical record (results, treatment, vaccinations, prescriptions) belongs to the practice as controller; the platform processes it as processor and does not use it for its own purposes or for model training.',
                        'An animal\'s health data is not the owner\'s personal data, but it is linked to the owner. Whether and when a special regime for health data applies is determined by a lawyer. :pending',
                        'Record sharing between practices happens only with the owner\'s active consent, with an expiry, and the owner can withdraw it.',
                    ],
                ],
                [
                    'h' => '5. Recipients and sub-processors',
                    'p' => [
                        'The list is generated from the services enabled and configured in this installation.',
                    ],
                    'block' => 'processors',
                ],
                [
                    'h' => '6. Transfers outside BiH',
                    'p' => [
                        'Some sub-processors operate outside BiH and the EEA (e.g. in the USA). The transfer mechanism and conditions are set with a lawyer and attached to the processing agreement. :pending',
                    ],
                ],
                [
                    'h' => '7. Retention',
                    'p' => [
                        'Periods are given in the table in section 2. Periods for veterinary records and accounting documents are set by law and are not confirmed in this version. :pending',
                    ],
                ],
                [
                    'h' => '8. Your rights',
                    'p' => [
                        'You have the right of access, rectification, erasure, restriction, portability and objection, and the right to withdraw consent.',
                        'Owners can export or delete their own account at /vlasnik/zahtev (the confirmation link is valid :link_hours h; deletion runs after :grace days and can be cancelled until then; the record and invoices stay with the practice as required by law :pending).',
                        'Send other requests through the Data request page or to :email. The internal response period is :days days :verify.',
                    ],
                ],
                [
                    'h' => '9. Artificial intelligence and automated decisions',
                    'p' => [
                        'AI draft notes are off by default. When a practice enables them, the text the user submits is sent to the AI provider named in the sub-processor list, and the result is only a draft confirmed by the veterinarian. The platform makes no automated decisions with legal effect.',
                    ],
                ],
                [
                    'h' => '10. Minors',
                    'p' => [
                        'Owners are normally adults. Conditions for minor users and parental consent are determined with a lawyer. :pending',
                    ],
                ],
                [
                    'h' => '11. Public directory and unclaimed profiles',
                    'p' => [
                        'The directory of veterinary facilities contains publicly available business data. For profiles the facility has not claimed, the data source and legal basis (legitimate interest) await a lawyer. :pending',
                        'Correction or removal: every profile has a "Report a mistake or request removal" link (/imenik/{profile}/ispravka); a removal request hides the profile from the public directory immediately and an administrator reviews the request. You can also write to :email. Response period: :days days :verify.',
                    ],
                ],
                [
                    'h' => '12. QR profile and lost pets',
                    'p' => [
                        'The public pet page (QR) shows only the essentials: name, species, breed, colour, microchip and owner contact (name, city, phone). It opens with a token, is not indexed and is not cached. A lost-pet report is public for :lost_days days. Control over phone visibility and token expiry await a lawyer. :pending',
                    ],
                ],
                [
                    'h' => '13. Cookies',
                    'p' => [
                        'We use only necessary and functional cookies; there are no analytics or marketing cookies. Details are in the Cookie policy.',
                    ],
                ],
                [
                    'h' => '14. Security',
                    'p' => [
                        'Measures include per-practice data isolation at the database level (RLS), a second factor for staff, an immutable access log and not storing location coordinates. No measure guarantees complete security.',
                    ],
                ],
                [
                    'h' => '15. Complaint to the supervisory authority',
                    'p' => [
                        'You may lodge a complaint with the competent supervisory authority (Personal Data Protection Agency in BiH) :verify.',
                    ],
                ],
                [
                    'h' => '16. Changes and version',
                    'p' => [
                        'The current document version is :version. We notify users of material changes. :pending',
                    ],
                ],
            ],
        ],
        'cookies' => [
            'title' => 'Cookie policy',
            'lead' => 'Which cookies and similar technologies Moj Veterinar uses. There is no analytics or marketing, so there is no consent banner.',
            'sections' => [
                [
                    'h' => '1. What we use',
                    'p' => [
                        'The table is generated from the application settings (session name and duration).',
                    ],
                    'block' => 'cookies',
                ],
                [
                    'h' => '2. Analytics and marketing',
                    'p' => [
                        'We do not use analytics or marketing cookies and do not embed third-party tracking tools. This information is therefore enough, without a consent banner. If that changes, we will add a banner and consent log before introducing them. :pending',
                    ],
                ],
                [
                    'h' => '3. Click-to-load video',
                    'p' => [
                        'The video guide loads only after a click (youtube-nocookie.com). The video provider may then set its own cookies under its own rules.',
                    ],
                ],
                [
                    'h' => '4. How to manage',
                    'p' => [
                        'Necessary cookies cannot be switched off without losing sign-in. You can clear local storage and the app cache in your browser settings.',
                    ],
                ],
            ],
        ],
        'dpa' => [
            'title' => 'Data processing (processor)',
            'lead' => 'Public notice of the processing relationship: the practice is the controller, :company is the processor. This is not a signed contract; a signed data processing agreement (DPA) can be requested at :email. Working draft.',
            'sections' => [
                [
                    'h' => '1. Subject, duration, nature and purpose',
                    'p' => [
                        'The platform processes the practice\'s data about owners and animals to keep records, schedule, bill and communicate, for the term of the contract with the practice. :pending',
                    ],
                ],
                [
                    'h' => '2. Types of data and categories of data subjects',
                    'p' => [
                        'Categories of data and persons are in the table (owners, practice staff, animals).',
                    ],
                    'block' => 'inventory',
                ],
                [
                    'h' => '3. Controller\'s instructions',
                    'p' => [
                        'The processor processes data only on the practice\'s documented instructions and does not use it for its own purposes or for model training.',
                    ],
                ],
                [
                    'h' => '4. Confidentiality',
                    'p' => ['Staff with access are bound to confidentiality. :pending'],
                ],
                [
                    'h' => '5. Security measures',
                    'p' => [
                        'Per-practice data isolation at the database level (RLS), roles and permissions, a second factor for staff, an immutable access log, antivirus scanning of uploaded documents, limits on sign-in attempts. The full description of measures awaits a lawyer and technical review. :pending',
                    ],
                ],
                [
                    'h' => '6. Sub-processors',
                    'p' => [
                        'The list below is generated from the services enabled in this installation. Practices are notified of changes and have a right to object. :pending',
                    ],
                    'block' => 'processors',
                ],
                [
                    'h' => '7. Transfers outside BiH',
                    'p' => [
                        'Conditions and the mechanism for transfers to sub-processors outside BiH and the EEA are set with a lawyer. :pending',
                    ],
                ],
                [
                    'h' => '8. Assistance to the controller',
                    'p' => [
                        'The processor assists the practice with data subject requests, impact assessments and breaches. An owner can export or delete their own account data (/vlasnik/zahtev).',
                    ],
                ],
                [
                    'h' => '9. Personal data breach',
                    'p' => [
                        'The processor notifies the practice of a breach without undue delay and in time for the controller to notify the supervisory authority within the legal deadline (assumed 72 h :verify). :pending',
                    ],
                ],
                [
                    'h' => '10. Audit and inspection',
                    'p' => [
                        'The practice may request information necessary to demonstrate compliance. The audit procedure awaits a lawyer. :pending',
                    ],
                ],
                [
                    'h' => '11. Return and deletion on termination',
                    'p' => [
                        'On termination, data is returned or deleted under the contract; periods and legal retention await a lawyer. :pending',
                    ],
                ],
                [
                    'h' => '12. Liability and governing law',
                    'p' => ['Awaiting a lawyer. :pending'],
                ],
            ],
        ],
        'imprint' => [
            'title' => 'Legal information',
            'lead' => 'Publisher details for the Moj Veterinar platform. Values come from environment settings (LEGAL_COMPANY_*); unfilled fields show [POPUNITI] (to be filled).',
            'sections' => [
                [
                    'h' => 'Publisher',
                    'block' => 'company',
                ],
                [
                    'h' => 'Data protection supervisory authority',
                    'p' => ['Personal Data Protection Agency in BiH :verify. :pending'],
                ],
            ],
        ],
        'request' => [
            'title' => 'Data request',
            'lead' => 'Exercising your rights: access, rectification, erasure, objection. Requests go to the data protection contact.',
            'sections' => [
                [
                    'h' => 'Quick routes',
                    'ul' => [
                        'Animal owner: export or delete your account at /vlasnik/zahtev (confirmed by a link sent by e-mail).',
                        'Facility directory: correct or remove a profile with the "Report a mistake or request removal" link on the profile itself.',
                        'Marketing opt-out: the unsubscribe link in every message.',
                    ],
                ],
                [
                    'h' => 'Other requests',
                    'p' => [
                        'If your request concerns a record at a practice, the practice is the controller and may direct you to submit it to them; we will forward it when needed. Internal response period: :days days :verify.',
                    ],
                    'block' => 'request_form',
                ],
            ],
        ],
    ],
];
