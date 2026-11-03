<?php

/*
 * Fictional sample workspace. All names, addresses, insurers and numbers are invented.
 * Citations point at a document file plus a phrase found in the cited passage.
 */

return [
    'workspace' => [
        'name' => 'Bluepeak Clinic',
        'brand_color' => '#0d9488',
        'assistant_name' => 'Bluepeak Care Assistant',
        'welcome_message' => 'Hi! I can help with appointments, opening hours, insurance and general clinic questions. What would you like to know?',
    ],

    'starter_questions' => [
        'Which insurance plans do you accept?',
        'What is your cancellation policy?',
        'How do I get my test results?',
        'Are you open on Saturdays?',
    ],

    'documents' => [
        'patient-faq.md' => 'Patient FAQ',
        'appointment-policy.md' => 'Appointment Policy',
        'billing-and-insurance.md' => 'Billing and Insurance',
        'visiting-and-facilities.md' => 'Opening Hours and Facilities',
    ],

    'conversations' => [
        ['channel' => 'widget', 'days_ago' => 13, 'exchanges' => [
            ['q' => 'Do you take Summit Care insurance?', 'a' => 'Yes. Bluepeak Clinic is in-network for Summit Care Insurance Silver, Gold and Platinum plans [1]. Please bring your insurance card to every appointment [1].', 'cites' => [['billing-and-insurance.md', 'Summit Care']], 'topic' => 'Insurance', 'feedback' => 'up'],
        ]],
        ['channel' => 'widget', 'days_ago' => 12, 'exchanges' => [
            ['q' => 'What happens if I miss my appointment?', 'a' => 'Appointments missed or cancelled with less than 24 hours’ notice are recorded as missed, and a $40 fee applies to self-pay patients [1]. If it was outside your control, contact the clinic and the fee may be waived [1].', 'cites' => [['appointment-policy.md', 'Missed Appointments']], 'topic' => 'Appointments', 'feedback' => 'up'],
        ]],
        ['channel' => 'widget', 'days_ago' => 11, 'exchanges' => [
            ['q' => 'How much is a visit without insurance?', 'a' => 'A standard 15-minute appointment is $85 and a 30-minute long appointment is $140 for self-pay patients [1]. Telehealth video appointments are $65 [1].', 'cites' => [['billing-and-insurance.md', 'Self-Pay Prices']], 'topic' => 'Pricing'],
        ]],
        ['channel' => 'widget', 'days_ago' => 10, 'exchanges' => [
            ['q' => 'Do you do dental cleanings?', 'a' => 'I’m sorry, I couldn’t find information about dental care in Bluepeak Clinic’s documents. Please contact Bluepeak Clinic directly and they’ll be happy to help.', 'unanswered' => true, 'topic' => 'Services'],
        ]],
        ['channel' => 'widget', 'days_ago' => 9, 'exchanges' => [
            ['q' => 'When are blood tests done?', 'a' => 'Blood tests are by appointment only, Monday to Friday from 8:00am to 11:30am [1]. Most results are ready within three to five working days and appear in the patient portal [2].', 'cites' => [['visiting-and-facilities.md', 'Blood tests'], ['patient-faq.md', 'three to five working days']], 'topic' => 'Tests And Results', 'feedback' => 'up'],
        ]],
        ['channel' => 'widget', 'days_ago' => 8, 'exchanges' => [
            ['q' => 'Are you open Saturday?', 'a' => 'Yes, on Saturdays the clinic is open from 9:00am to 1:00pm for pre-booked appointments only [1].', 'cites' => [['visiting-and-facilities.md', 'Saturday']], 'topic' => 'Opening Hours'],
            ['q' => 'And who do I call at night?', 'a' => 'When the clinic is closed, call the regional after-hours nurse line on (555) 017-4499 for urgent medical advice. In an emergency, call 911 [1].', 'cites' => [['visiting-and-facilities.md', 'after-hours nurse line']], 'topic' => 'Opening Hours', 'feedback' => 'up'],
        ]],
        ['channel' => 'widget', 'days_ago' => 7, 'exchanges' => [
            ['q' => 'How far ahead should I get travel vaccines?', 'a' => 'Travel vaccines should be booked at least six weeks before you travel [1]. A travel vaccine consultation costs $55 for self-pay patients [2].', 'cites' => [['patient-faq.md', 'six weeks'], ['billing-and-insurance.md', 'Travel vaccine consultation']], 'topic' => 'Vaccinations'],
        ]],
        ['channel' => 'widget', 'days_ago' => 6, 'exchanges' => [
            ['q' => 'Can I get a COVID booster this week?', 'a' => 'I’m sorry, I couldn’t find information about COVID boosters in Bluepeak Clinic’s documents. Please contact Bluepeak Clinic directly and they’ll be happy to help.', 'unanswered' => true, 'topic' => 'Vaccinations', 'feedback' => 'down'],
        ]],
        ['channel' => 'widget', 'days_ago' => 5, 'exchanges' => [
            ['q' => 'How do I order my repeat prescription?', 'a' => 'Request repeat prescriptions through the patient portal or with a form at reception, and allow two working days [1]. Prescriptions can be sent to any pharmacy, including Hollow Lane Pharmacy next door [1].', 'cites' => [['patient-faq.md', 'repeat prescription']], 'topic' => 'Prescriptions', 'feedback' => 'up'],
        ]],
        ['channel' => 'widget', 'days_ago' => 4, 'exchanges' => [
            ['q' => 'Is there parking for wheelchairs?', 'a' => 'Yes. The free patient car park has six accessible spaces next to the main entrance [1], and the clinic is fully accessible with step-free access throughout [1].', 'cites' => [['visiting-and-facilities.md', 'accessible spaces']], 'topic' => 'Facilities'],
        ]],
        ['channel' => 'widget', 'days_ago' => 2, 'exchanges' => [
            ['q' => 'How late can I be for my appointment?', 'a' => 'Please arrive five minutes early. If you are more than 10 minutes late, you may be asked to rebook so other patients are not kept waiting [1].', 'cites' => [['appointment-policy.md', 'more than 10 minutes late']], 'topic' => 'Appointments'],
        ]],
        ['channel' => 'widget', 'days_ago' => 1, 'exchanges' => [
            ['q' => 'Do you have a dermatologist?', 'a' => 'I’m sorry, I couldn’t find information about dermatology in Bluepeak Clinic’s documents. Please contact Bluepeak Clinic directly and they’ll be happy to help.', 'unanswered' => true, 'topic' => 'Services'],
        ]],
        ['channel' => 'widget', 'days_ago' => 0, 'exchanges' => [
            ['q' => 'Can I pay with my HSA card?', 'a' => 'Yes, the clinic accepts health savings account (HSA) cards, as well as debit and credit cards, contactless payments and cash [1].', 'cites' => [['billing-and-insurance.md', 'Payment Methods']], 'topic' => 'Billing'],
        ]],
    ],
];
