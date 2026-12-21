<?php

/*
 | Customer reviews (App\Services\ReviewService, API\User\UserReviewController).
 */
return [
    // Older customer app versions send userReview/add without service_type / service_transaction_id.
    // When true, such a review is linked to the customer's most recent completed, not-yet-reviewed transaction
    // with that astrologer (all eligibility rules still apply); with none, it is rejected with 422.
    // When false, those requests are rejected with 422 ("service_type is required").
    'legacy_autolink' => filter_var(env('REVIEW_LEGACY_AUTOLINK', true), FILTER_VALIDATE_BOOLEAN),
];
