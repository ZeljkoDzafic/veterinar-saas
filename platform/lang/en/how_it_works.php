<?php

return [
    'meta_title' => 'How Moj Veterinar works: steps for clinics and pet owners',
    'meta_description' => 'Step by step: how a clinic keeps records and vaccinations, and how a pet owner or farmer finds a clinic, follows the record and books an appointment.',
    'og_image_alt' => 'Moj Veterinar',
    'eyebrow' => 'How it works',
    'title' => 'Step by step, for the clinic and for the owner',
    'lead' => 'Moj Veterinar has two entrances: a panel for clinic staff and a portal for pet owners and farmers. Pick yours and see what the work looks like, with screens from the demo environment.',
    'demo_note' => 'All screens are from the demo environment with made-up data.',
    'jump_label' => 'Choose your audience',
    'step' => 'Step :n',
    'audience_practice' => 'For clinics',
    'audience_owner' => 'For owners and farmers',

    'practice' => [
        'title' => 'For a veterinary clinic',
        'lead' => 'Staff work in the panel at /practice: patients, vaccinations, appointments and clinical records in one place.',
        'steps' => [
            ['title' => 'Sign in as staff', 'text' => 'Sign-in is at /practice. In production a second step is required besides the password: a code sent by email, with an optional authenticator app (TOTP).', 'alt' => 'Staff sign-in screen of the clinic panel'],
            ['title' => 'Add the owner and the patient', 'text' => 'For a patient you enter the owner, name, species and breed, sex, date of birth, microchip and passport number, and, if needed, weight and medical alerts.', 'alt' => 'Form for adding a new patient with owner, name, species and microchip fields'],
            ['title' => 'Find a patient', 'text' => 'The patient list has search and filters. From it you open the record or edit the animal\'s details.', 'alt' => 'Patient list with search, species, microchip and status columns'],
            ['title' => 'Keep track of vaccination due dates', 'text' => 'The dashboard shows the vaccination schedule: due dates in the next 60 days and overdue ones. From the menu you open the appointment calendar, visits, clinical records and vaccinations.', 'alt' => 'Dashboard with the vaccination schedule and the panel menu'],
        ],
    ],

    'owner' => [
        'title' => 'For pet owners and farmers',
        'lead' => 'The portal works in the browser and can be added to your phone\'s home screen. In the same portal, farmers see the farms, withdrawal periods and samples entered by their clinic.',
        'steps' => [
            ['title' => 'Find a clinic', 'text' => 'The directory lists veterinary facilities by city, type of facility and animal species, with filters for emergency service and weekend hours.', 'alt' => 'Directory of veterinary facilities with filters and three sample entries'],
            ['title' => 'Sign in to the portal', 'text' => 'Enter the phone number you gave the clinic and you get a code, or sign in with email and password after registering.', 'alt' => 'Owner portal sign-in screen with email, password and phone number fields'],
            ['title' => 'Check your pet\'s record', 'text' => 'The pet card, vaccinations with their date and next due date, deworming, visits and results. The same rule applies to animals and herds: you see what the clinic has entered.', 'alt' => 'Pet record in the portal with basic details and a list of vaccinations'],
            ['title' => 'Book an appointment', 'text' => 'Choose the pet, the service and the date, then look at the available slots. In an emergency, call the clinic first.', 'alt' => 'Appointment booking form with pet, service and date selection'],
        ],
    ],

    'video_soon' => 'Video coming soon',
    'video_soon_text' => 'The video guide is being prepared. Until then, follow the steps above.',
    'video_play' => 'Play video: :title',
    'video_privacy' => 'The video loads only when you click. Until then nothing is sent to YouTube.',
    'video_transcript' => 'Video transcript',
    'video_noscript' => 'Open the video on YouTube',
    'video_heading' => 'Watch it in a minute',
    'video_title' => 'Video: how Moj Veterinar works',
    'video_privacy_wistia' => 'The video loads only when you click. Until then nothing is sent to Wistia.',
    'video_noscript_wistia' => 'Open the video on Wistia',
    'video_music' => 'Music: ":track" (shortened) Kevin MacLeod (incompetech.com), CC BY 4.0',

    'cta_title' => 'Ready to start?',
    'cta_lead' => 'Staff sign in to the panel, owners to the portal. A clinic that is not in the directory can be added with a request.',
    'cta_practice' => 'Staff sign-in',
    'cta_practice_add' => 'Add a clinic to the directory',
    'cta_owner' => 'Open my portal',
    'cta_owner_find' => 'Find a vet',

    'faq_title' => 'Frequently asked questions',
    'faq' => [
        ['q' => 'Do I have to install an app?', 'a' => 'No. The owner portal works in the browser. For quicker access it can be added to your phone\'s home screen.'],
        ['q' => 'How do I sign in as an owner?', 'a' => 'With the phone number you gave the clinic: the code arrives through the channel the clinic has set up. After registering you can also use email and password.'],
        ['q' => 'Do vaccination reminders arrive without my consent?', 'a' => 'No. A reminder arrives before the due date, with the owner\'s consent.'],
        ['q' => 'What about farms and livestock?', 'a' => 'The portal has a section for farms, withdrawal periods and samples. The clinic enters the data, so the section stays empty until it does.'],
        ['q' => 'Can I ask for an export or deletion of my data?', 'a' => 'Yes, on a separate page and without signing in. The page is here: :link.'],
        ['q' => 'My clinic is not in the directory, or the details are wrong. What can I do?', 'a' => 'On the clinic\'s page you can send a correction or a request to claim the profile, and you add a new clinic with a request.'],
        ['q' => 'Does the portal replace a vet?', 'a' => 'No. The portal view is informational and does not replace a vet\'s advice. In an emergency, call the clinic first.'],
    ],
    'faq_privacy_link' => 'My data',
    'languages' => 'Language',
];
