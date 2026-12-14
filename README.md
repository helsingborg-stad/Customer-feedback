# Customer Feedback

This WordPress plugin adds a feedback form to the end of every page (or any other activated post type). The visitor can then answer a question like "did the information on the current page help you?", yes or no. The results will be stored and presented in the admin area.

Summary emails
--------------

In Feedback Options, each recipient can select a daily, weekly, or monthly interval and a delivery time in the site timezone. Weekly summaries use the selected weekday; monthly summaries use its first occurrence in the month. When no day or time is selected, summaries are sent at 10:00, on Monday for weekly summaries and on the first day of the month for monthly summaries. Delivery depends on WordPress cron and may be delayed until the site receives a visit.

Filter reference
----------------

#### CustomerFeedback/post_types

> Array with post type slugs where the customer feedback form should be shown

*Example:*

```php
add_filter('CustomerFeedback/post_types', function ($postTypes) {
    $postTypes[] = 'post';
    return $postTypes;
});
```

---

## Disable auto enqueue function on loop end
define('CUSTOMER_FEEDBACK_DISABLE_AUTO_LOAD', true);