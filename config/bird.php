<?php

/*
|--------------------------------------------------------------------------
| Bird CRM contact field mappings
|--------------------------------------------------------------------------
|
| Every Bird contact attribute the booking (/booking) and onboarding
| (/onboarding) flows write, and the option IDs for Bird's select fields.
| Credentials live in config/services.php ('bird').
|
| Attribute keys are case-sensitive and must match the Bird workspace schema.
| Select fields take Bird's internal option IDs, not the labels shown in
| Bird, except "Instructor Availability", whose option values are the labels.
|
| What each field means and when it is filled: docs/bird-onboarding-field-matrix.md
|
*/

return [

    'attributes' => [
        // Contact details (step 1, both flows)
        'first_name' => 'firstName',
        'last_name' => 'lastName',
        'postal_code' => 'postalCode',
        'subscribed_email' => 'subscribedEmail',
        'subscribed_sms' => 'subscribedSms',
        'subscribed_whatsapp' => 'subscribedWhatsApp',
        'source' => 'source',
        'gclid' => 'gclid',

        // Short /booking form only
        'instructor_availability' => 'instructorAvailability',
        // The select-type Transmission field; plain "transmission" is a duplicate text field.
        'transmission' => 'transmission1',

        // /onboarding booking details
        'payment_taken' => 'paymentTaken',
        'payment_type' => 'paymentType',
        'booking_value' => 'bookingValue',
        'alternative_booking_info' => 'alternativeBookingInfo',
        'instructor' => 'instructor',
        'date_of_first_lesson' => 'dateOfFirstLesson',
        'booking_url' => 'bookingUrl',
    ],

    'options' => [
        // Payment Taken? (attributes.paymentTaken)
        'payment_taken' => [
            'yes' => 'option-1',
            'no' => 'option-2',
        ],

        // Payment type (attributes.paymentType). Monthly is not offered in onboarding.
        'payment_type' => [
            'weekly' => 'option-1',
            'monthly' => 'option-2',
            'upfront' => 'option-3',
        ],

        // Transmission (attributes.transmission1), keyed by the /booking form value
        'transmission' => [
            'manual' => 'option-1',
            'automatic' => 'option-2',
            'both' => 'option-3',
        ],

        // Instructor Availability (attributes.instructorAvailability): labels, not option IDs
        'instructor_availability' => [
            'yes' => 'Yes',
            'no' => 'No',
        ],
    ],

];
