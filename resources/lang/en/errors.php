<?php

return [
    'error' => 'Error',
    'error_code' => 'Error Code: :code',
    'back_to_home' => 'Back to Home',
    'back_to_dashboard' => 'Go to Dashboard',
    'go_back' => 'Go back to previous page',
    'reload' => 'Reload Page',
    'contact_support' => 'Support',
    'error_details' => 'Technical Details',
    'technical_details' => 'Additional Information',

    // Status codes
    '400' => [
        'title' => 'Bad Request',
        'subtitle' => 'The request could not be processed.',
        'description' => 'The server cannot understand the request due to invalid syntax or parameters. Please verify your data and try again.',
    ],
    '401' => [
        'title' => 'Unauthorized',
        'subtitle' => 'Authentication is required to proceed.',
        'description' => 'You need to be signed in to your account to access this page or resource.',
    ],
    '402' => [
        'title' => 'Payment Required',
        'subtitle' => 'Payment is required to continue.',
        'description' => 'Access to this resource requires an active subscription or confirmed payment.',
    ],
    '403' => [
        'title' => 'Access Denied',
        'subtitle' => 'Insufficient permissions for this resource.',
        'description' => 'You do not have permission to view this page or perform this action. If you believe this is a mistake, contact your administrator.',
    ],
    '404' => [
        'title' => 'That page wandered off',
        'subtitle' => 'The requested page does not exist or has moved.',
        'description' => 'The link you followed may be broken, or the page may have been moved. Try one of the routes below.',
    ],
    '419' => [
        'title' => 'Page Expired',
        'subtitle' => 'Your security session has expired.',
        'description' => 'For security reasons, your CSRF session token has expired due to inactivity. Please reload the page and try again.',
    ],
    '422' => [
        'title' => 'Unprocessable Entity',
        'subtitle' => 'The provided data could not be processed.',
        'description' => 'The submitted data contains validation errors or missing required fields.',
    ],
    '429' => [
        'title' => 'Too Many Requests',
        'subtitle' => 'Request rate limit exceeded.',
        'description' => 'You have made too many requests in a short period of time. Please wait a moment before trying again.',
    ],
    '500' => [
        'title' => 'Something went wrong here',
        'subtitle' => 'An unexpected server error occurred.',
        'description' => 'Our servers encountered an unexpected condition while processing your request. The issue has been logged for investigation.',
    ],
    '502' => [
        'title' => 'Bad Gateway',
        'subtitle' => 'Invalid response from upstream server.',
        'description' => 'The server received an invalid response while attempting to fulfill your request.',
    ],
    '503' => [
        'title' => 'Service Unavailable',
        'subtitle' => 'Under maintenance or temporarily overloaded.',
        'description' => 'We are currently performing scheduled maintenance or experiencing heavy traffic. The service will be restored shortly.',
    ],
    '504' => [
        'title' => 'Gateway Timeout',
        'subtitle' => 'The server took too long to respond.',
        'description' => 'The upstream server failed to send a response in time. Please try again in a few moments.',
    ],
];
