<?php

/*
 * Fictional sample workspace. All names, addresses and numbers are invented.
 * Citations point at a document file plus a phrase found in the cited passage.
 */

return [
    'workspace' => [
        'name' => 'Northwind Legal',
        'brand_color' => '#1e3a8a',
        'assistant_name' => 'Northwind Legal Assistant',
        'welcome_message' => 'Hello! I can answer questions about Northwind Legal’s services, fees and appointments. How can I help?',
    ],

    'starter_questions' => [
        'How much does an initial consultation cost?',
        'How long does a simple will take?',
        'Do you offer payment plans?',
        'What should I bring to my first meeting?',
    ],

    'documents' => [
        'services-guide.md' => 'Guide to Our Services',
        'fee-policy.md' => 'Fees and Billing Policy',
        'client-faq.md' => 'Client FAQ',
        'office-and-contact.txt' => 'Office Hours and Contact Details',
    ],

    'conversations' => [
        ['channel' => 'widget', 'days_ago' => 12, 'exchanges' => [
            ['q' => 'How much is a first consultation?', 'a' => 'An initial consultation with a lawyer costs $150 and lasts up to 60 minutes, at the office or by video call [1]. If you instruct the firm on the same matter within 30 days, the $150 is credited against your first invoice [1]. There is also a free 20-minute introductory phone call [1].', 'cites' => [['fee-policy.md', 'Initial Consultation']], 'topic' => 'Pricing', 'feedback' => 'up'],
        ]],
        ['channel' => 'widget', 'days_ago' => 11, 'exchanges' => [
            ['q' => 'Do you do criminal defence?', 'a' => 'No, Northwind Legal does not handle criminal defence, immigration or personal injury claims, but the firm is happy to refer you to a trusted firm [1].', 'cites' => [['services-guide.md', 'What We Do Not Handle']], 'topic' => 'Services', 'feedback' => 'up'],
        ]],
        ['channel' => 'widget', 'days_ago' => 10, 'exchanges' => [
            ['q' => 'How much does a will cost for me and my wife?', 'a' => 'Mirror wills for a couple have a fixed fee of $750 [1]. A simple will for one person is $450 [1].', 'cites' => [['fee-policy.md', 'Mirror wills']], 'topic' => 'Pricing'],
            ['q' => 'And how long until we can sign?', 'a' => 'A simple will is usually ready to sign within ten working days of your first meeting [1]. Signing needs an in-person appointment with witnesses present [2].', 'cites' => [['services-guide.md', 'ten working days'], ['client-faq.md', 'witnesses present']], 'topic' => 'Wills And Estates', 'feedback' => 'up'],
        ]],
        ['channel' => 'widget', 'days_ago' => 9, 'exchanges' => [
            ['q' => 'Can I get free legal aid with you?', 'a' => 'Northwind Legal does not currently offer legal aid, but the team can point you to local firms and advice centres that do [1].', 'cites' => [['client-faq.md', 'legal aid']], 'topic' => 'Pricing'],
        ]],
        ['channel' => 'widget', 'days_ago' => 8, 'exchanges' => [
            ['q' => 'Do you handle immigration visas for spouses?', 'a' => 'I’m sorry, I couldn’t find information about immigration visas in Northwind Legal’s documents. Please contact Northwind Legal directly and they’ll be happy to help.', 'unanswered' => true, 'topic' => 'Immigration'],
        ]],
        ['channel' => 'widget', 'days_ago' => 7, 'exchanges' => [
            ['q' => 'Where can I park when I visit?', 'a' => 'Visitor parking is in the Harbor Lane car park behind the building, and it is free for up to two hours for clients. Ask reception to validate your ticket [1].', 'cites' => [['office-and-contact.txt', 'Parking']], 'topic' => 'Office And Location', 'feedback' => 'up'],
        ]],
        ['channel' => 'widget', 'days_ago' => 6, 'exchanges' => [
            ['q' => 'Can I pay my divorce fees in instalments?', 'a' => 'Yes. For family and estate matters you can spread payments over up to six monthly instalments at no extra cost, agreed in writing before work begins [1].', 'cites' => [['fee-policy.md', 'Payment Plans']], 'topic' => 'Pricing'],
        ]],
        ['channel' => 'widget', 'days_ago' => 5, 'exchanges' => [
            ['q' => 'What are your hours on Saturday?', 'a' => 'On Saturdays the office is open for appointments only, from 9:00am to 12:30pm, booked at least two days in advance [1].', 'cites' => [['office-and-contact.txt', 'Saturday']], 'topic' => 'Office And Location'],
        ]],
        ['channel' => 'widget', 'days_ago' => 4, 'exchanges' => [
            ['q' => 'Do you have a lawyer who speaks French?', 'a' => 'I don’t have information about French-speaking lawyers. Several team members speak Spanish and Polish, and a professional interpreter can be arranged for other languages [1].', 'cites' => [['client-faq.md', 'Spanish and Polish']], 'topic' => 'Languages', 'feedback' => 'down'],
        ]],
        ['channel' => 'widget', 'days_ago' => 3, 'exchanges' => [
            ['q' => 'How long does buying a house take?', 'a' => 'A typical residential purchase takes eight to twelve weeks from offer to completion [1]. Delays are most often caused by mortgage approvals, searches or other parties in the chain [1].', 'cites' => [['services-guide.md', 'eight to twelve weeks']], 'topic' => 'Property', 'feedback' => 'up'],
        ]],
        ['channel' => 'widget', 'days_ago' => 2, 'exchanges' => [
            ['q' => 'Can you help me sue my landlord for my deposit?', 'a' => 'I’m sorry, I couldn’t find information about tenancy deposit disputes in Northwind Legal’s documents. Please contact Northwind Legal directly and they’ll be happy to help.', 'unanswered' => true, 'topic' => 'Property'],
        ]],
        ['channel' => 'widget', 'days_ago' => 1, 'exchanges' => [
            ['q' => 'What happens if I pay an invoice late?', 'a' => 'Invoices are due within 14 days [1]. If an invoice is unpaid after 30 days, interest of 1.5% per month may be charged and work may be paused, but the firm will always contact you first [1].', 'cites' => [['fee-policy.md', 'Late Payment']], 'topic' => 'Billing'],
        ]],
        ['channel' => 'widget', 'days_ago' => 0, 'exchanges' => [
            ['q' => 'Is there an emergency number on Christmas Day?', 'a' => 'Yes. The office is closed between Christmas Day and New Year’s Day, but existing clients with urgent court deadlines can use the emergency line on (555) 014-2299 [1].', 'cites' => [['office-and-contact.txt', 'emergency line']], 'topic' => 'Office And Location'],
        ]],
    ],
];
