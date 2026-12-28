<?php

/*
|--------------------------------------------------------------------------
| Public country and city pages
|--------------------------------------------------------------------------
|
| Each country needs its own registration guidance taken from an official source:
| pages that only swap the place name are treated as spam by search engines.
| "aliases" are the lower-case spellings members type into their profile.
| Guidance last checked against the linked sources: December 2026.
|
*/

return [
    // Nothing about members is shown until a place has this many active seekers.
    'minimum_members' => 20,

    'countries' => [
        'bangladesh' => [
            'name' => 'Bangladesh',
            'in' => 'Bangladesh',
            'aliases' => ['bangladesh', 'বাংলাদেশ'],
            'cities' => ['dhaka' => 'Dhaka', 'chattogram' => 'Chattogram', 'sylhet' => 'Sylhet', 'khulna' => 'Khulna', 'rajshahi' => 'Rajshahi'],
            'city_aliases' => ['chattogram' => ['chittagong']],
            'registration' => [
                ['Register the nikah', 'Every Muslim marriage must be registered with a licensed Nikah Registrar, often called the Kazi.'],
                ['Register on the day if you can', 'If the Nikah Registrar conducts the marriage, they register it at once.'],
                ['Otherwise, report it within 30 days', 'If someone else conducts the nikah, the groom must report it to the Nikah Registrar within 30 days. Not doing so is an offence.'],
            ],
            'source' => ['Muslim Marriages and Divorces (Registration) Act, 1974', 'https://bdlaws.minlaw.gov.bd/act-476.html'],
        ],
        'pakistan' => [
            'name' => 'Pakistan',
            'in' => 'Pakistan',
            'aliases' => ['pakistan'],
            'cities' => ['karachi' => 'Karachi', 'lahore' => 'Lahore', 'islamabad' => 'Islamabad', 'rawalpindi' => 'Rawalpindi', 'faisalabad' => 'Faisalabad'],
            'registration' => [
                ['Find the Nikah Registrar for your area', 'The Union Council licenses them, and every Muslim marriage must be registered.'],
                ['Report it if someone else conducts the nikah', 'The person who conducted it must report it to the Nikah Registrar. Failing to do so can be punished.'],
                ['Read the nikahnama before you sign', 'It is the official record of your marriage. Go through every clause with your family, and keep your copy.'],
            ],
            'source' => ['Muslim Family Laws Ordinance, 1961, section 5', 'https://sja.gos.pk/assets/Updated_Laws/Muslim%20Family%20Laws%20Ordinance.1961%20%28Amendments%20upto%20date%29.pdf'],
        ],
        'united-kingdom' => [
            'name' => 'United Kingdom',
            'in' => 'the United Kingdom',
            'aliases' => ['united kingdom', 'uk', 'u.k.', 'great britain', 'england', 'scotland', 'wales', 'northern ireland'],
            'cities' => ['london' => 'London', 'birmingham' => 'Birmingham', 'manchester' => 'Manchester', 'bradford' => 'Bradford', 'leicester' => 'Leicester', 'glasgow' => 'Glasgow'],
            'registration' => [
                ['A nikah alone may not be a legal marriage', 'In England and Wales, a religious ceremony counts in law only when the legal steps are followed as well.'],
                ['Give notice first', 'You both sign a legal statement at your local register office, and name the venue. The ceremony must take place within 12 months.'],
                ['Choose how to do it', 'Marry in a mosque that is registered for marriages, or have a civil ceremony as well as your nikah.'],
                ['Scotland and Northern Ireland differ', 'The steps above are for England and Wales, so check the local rules if you live elsewhere in the UK.'],
            ],
            'source' => ['GOV.UK: Marriages and civil partnerships', 'https://www.gov.uk/marriages-civil-partnerships'],
        ],
        'united-states' => [
            'name' => 'United States',
            'in' => 'the United States',
            'aliases' => ['united states', 'united states of america', 'usa', 'u.s.a.', 'us', 'u.s.', 'america'],
            'cities' => ['new-york' => 'New York', 'chicago' => 'Chicago', 'houston' => 'Houston', 'dallas' => 'Dallas', 'los-angeles' => 'Los Angeles', 'detroit' => 'Detroit'],
            'city_aliases' => ['new-york' => ['new york city', 'nyc']],
            'registration' => [
                ['Get a marriage licence before the nikah', 'Each state sets its own rules. You normally apply at a county or city clerk’s office with identification.'],
                ['Ask who may conduct it', 'Check with the clerk that your imam can legally perform marriages in that state.'],
                ['Make sure the licence is returned', 'After the ceremony the signed licence goes back to be recorded. Then you can order your marriage certificate.'],
            ],
            'source' => ['USA.gov: Marriage licence or certificate', 'https://www.usa.gov/marriage-certificate'],
        ],
        'canada' => [
            'name' => 'Canada',
            'in' => 'Canada',
            'aliases' => ['canada'],
            'cities' => ['toronto' => 'Toronto', 'mississauga' => 'Mississauga', 'montreal' => 'Montreal', 'calgary' => 'Calgary', 'edmonton' => 'Edmonton', 'ottawa' => 'Ottawa'],
            'city_aliases' => ['montreal' => ['montréal']],
            'registration' => [
                ['Check your province', 'Marriage rules are set by each province and territory. The steps below are for Ontario.'],
                ['Get a marriage licence', 'In Ontario you apply through your municipality, and the licence is valid for 3 months.'],
                ['Use an authorised officiant', 'Your imam must be registered under Ontario’s Marriage Act for the marriage to be valid. ServiceOntario publishes the list.'],
            ],
            'source' => ['Ontario.ca: Getting married', 'https://www.ontario.ca/page/getting-married'],
        ],
        'australia' => [
            'name' => 'Australia',
            'in' => 'Australia',
            'aliases' => ['australia'],
            'cities' => ['sydney' => 'Sydney', 'melbourne' => 'Melbourne', 'brisbane' => 'Brisbane', 'perth' => 'Perth', 'adelaide' => 'Adelaide'],
            'registration' => [
                ['Give notice at least one month before', 'You both complete a Notice of Intended Marriage and give it to an authorised celebrant, no more than 18 months ahead.'],
                ['Check that your imam is authorised', 'Only an authorised celebrant can perform a legal marriage, including a religious one.'],
            ],
            'source' => ['Attorney-General’s Department: Get married', 'https://www.ag.gov.au/families-and-marriage/marriage/get-married'],
        ],
        'united-arab-emirates' => [
            'name' => 'United Arab Emirates',
            'in' => 'the United Arab Emirates',
            'aliases' => ['united arab emirates', 'uae', 'u.a.e.', 'emirates'],
            'cities' => ['dubai' => 'Dubai', 'abu-dhabi' => 'Abu Dhabi', 'sharjah' => 'Sharjah', 'ajman' => 'Ajman'],
            'registration' => [
                ['Take the premarital screening', 'Muslim couples both need a valid medical certificate before the contract can be registered.'],
                ['Have the wali present', 'In Dubai, the bride’s guardian must be there.'],
                ['Register the contract', 'A Muslim marriage contract is registered in a Sharia court.'],
            ],
            'source' => ['U.AE: Marriage as per the Sharia law', 'https://u.ae/en/information-and-services/social-affairs/marriages/marriage-as-per-the-sharia-law'],
        ],
    ],
];
