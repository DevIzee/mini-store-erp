<?php

// Messages d'erreur de l'API, indexés par clé (ex. __('errors.unauthenticated')).
return [
    'unauthenticated' => 'Authentification requise.',
    'validation_error' => 'Les données soumises sont invalides.',
    'not_found' => 'Ressource introuvable.',
    'forbidden' => "Vous n'avez pas la permission d'effectuer cette action.",
    'too_many_requests' => 'Trop de requêtes. Veuillez réessayer plus tard.',
    'internal_error' => "Une erreur inattendue s'est produite.",
    'session_expired' => 'Session expirée. Veuillez vous reconnecter.',
    'fiscal_year_closed' => 'Aucun exercice fiscal ouvert. Créez ou ouvrez un exercice avant de continuer.',
    'method_not_allowed' => 'Méthode HTTP non autorisée.',
    'csrf_token_mismatch' => 'Jeton de sécurité manquant ou expiré. Veuillez réessayer.',
    'service_unavailable' => 'Service temporairement indisponible. Veuillez réessayer dans un instant.',
];
