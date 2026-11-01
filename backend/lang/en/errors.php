<?php

// Messages d'erreur de l'API, indexés par clé (ex. __('errors.unauthenticated')).
return [
    'unauthenticated' => 'Authentication required.',
    'validation_error' => 'The submitted data is invalid.',
    'not_found' => 'Resource not found.',
    'forbidden' => 'You do not have permission to perform this action.',
    'too_many_requests' => 'Too many requests. Please try again later.',
    'internal_error' => 'An unexpected error occurred.',
    'session_expired' => 'Session expired. Please sign in again.',
    'fiscal_year_closed' => 'No open fiscal year. Create or open one before continuing.',
    'method_not_allowed' => 'Method not allowed.',
    'csrf_token_mismatch' => 'Security token missing or expired. Please try again.',
    'service_unavailable' => 'Service temporarily unavailable. Please try again shortly.',
];
