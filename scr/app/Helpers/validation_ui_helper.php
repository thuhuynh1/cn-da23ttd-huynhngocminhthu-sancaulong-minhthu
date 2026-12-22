<?php

if (! function_exists('form_error_class')) {
    function form_error_class(string $field, array $errors): string
    {
        return isset($errors[$field]) ? 'is-invalid' : '';
    }
}

if (! function_exists('form_error_feedback')) {
    function form_error_feedback(string $field, array $errors): string
    {
        if (! isset($errors[$field])) {
            return '';
        }

        return '<div class="invalid-feedback">' . esc($errors[$field]) . '</div>';
    }
}
