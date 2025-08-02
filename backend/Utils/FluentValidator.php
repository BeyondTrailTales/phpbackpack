<?php
/**
 * Fluent Validator Class
 * 
 * Provides chainable validation methods for API inputs
 */

namespace BeyondTrailTales\Utils;

class Validator {
    private $data;
    private $errors = [];
    
    public function __construct($data) {
        $this->data = $data;
    }
    
    /**
     * Validate required field
     */
    public function required($field, $message = null) {
        if (!isset($this->data[$field]) || $this->data[$field] === '' || $this->data[$field] === null) {
            $this->errors[$field][] = $message ?: "{$field} is required";
        }
        return $this;
    }
    
    /**
     * Validate string
     */
    public function string($field, $message = null) {
        if (isset($this->data[$field]) && !is_string($this->data[$field])) {
            $this->errors[$field][] = $message ?: "{$field} must be a string";
        }
        return $this;
    }
    
    /**
     * Validate integer
     */
    public function integer($field, $message = null) {
        if (isset($this->data[$field]) && (!is_numeric($this->data[$field]) || (int)$this->data[$field] != $this->data[$field])) {
            $this->errors[$field][] = $message ?: "{$field} must be an integer";
        }
        return $this;
    }
    
    /**
     * Validate float/decimal
     */
    public function float($field, $message = null) {
        if (isset($this->data[$field]) && !is_numeric($this->data[$field])) {
            $this->errors[$field][] = $message ?: "{$field} must be a number";
        }
        return $this;
    }
    
    /**
     * Validate boolean
     */
    public function boolean($field, $message = null) {
        if (isset($this->data[$field])) {
            $value = $this->data[$field];
            if (!is_bool($value) && $value !== 0 && $value !== 1 && 
                $value !== '0' && $value !== '1' && 
                $value !== 'true' && $value !== 'false') {
                $this->errors[$field][] = $message ?: "{$field} must be a boolean";
            }
        }
        return $this;
    }
    
    /**
     * Validate email
     */
    public function email($field, $message = null) {
        if (isset($this->data[$field]) && !filter_var($this->data[$field], FILTER_VALIDATE_EMAIL)) {
            $this->errors[$field][] = $message ?: "{$field} must be a valid email";
        }
        return $this;
    }
    
    /**
     * Validate date
     */
    public function date($field, $format = 'Y-m-d', $message = null) {
        if (isset($this->data[$field])) {
            $d = \DateTime::createFromFormat($format, $this->data[$field]);
            if (!$d || $d->format($format) !== $this->data[$field]) {
                $this->errors[$field][] = $message ?: "{$field} must be a valid date";
            }
        }
        return $this;
    }
    
    /**
     * Validate minimum length
     */
    public function minLength($field, $min, $message = null) {
        if (isset($this->data[$field]) && strlen($this->data[$field]) < $min) {
            $this->errors[$field][] = $message ?: "{$field} must be at least {$min} characters";
        }
        return $this;
    }
    
    /**
     * Validate maximum length
     */
    public function maxLength($field, $max, $message = null) {
        if (isset($this->data[$field]) && strlen($this->data[$field]) > $max) {
            $this->errors[$field][] = $message ?: "{$field} must be no more than {$max} characters";
        }
        return $this;
    }
    
    /**
     * Validate value is in allowed list
     */
    public function in($field, $allowed, $message = null) {
        if (isset($this->data[$field]) && !in_array($this->data[$field], $allowed, true)) {
            $allowedStr = implode(', ', $allowed);
            $this->errors[$field][] = $message ?: "{$field} must be one of: {$allowedStr}";
        }
        return $this;
    }
    
    /**
     * Validate minimum value
     */
    public function min($field, $min, $message = null) {
        if (isset($this->data[$field]) && is_numeric($this->data[$field]) && $this->data[$field] < $min) {
            $this->errors[$field][] = $message ?: "{$field} must be at least {$min}";
        }
        return $this;
    }
    
    /**
     * Validate maximum value
     */
    public function max($field, $max, $message = null) {
        if (isset($this->data[$field]) && is_numeric($this->data[$field]) && $this->data[$field] > $max) {
            $this->errors[$field][] = $message ?: "{$field} must be no more than {$max}";
        }
        return $this;
    }
    
    /**
     * Validate URL
     */
    public function url($field, $message = null) {
        if (isset($this->data[$field]) && !filter_var($this->data[$field], FILTER_VALIDATE_URL)) {
            $this->errors[$field][] = $message ?: "{$field} must be a valid URL";
        }
        return $this;
    }
    
    /**
     * Validate array
     */
    public function array($field, $message = null) {
        if (isset($this->data[$field]) && !is_array($this->data[$field])) {
            $this->errors[$field][] = $message ?: "{$field} must be an array";
        }
        return $this;
    }
    
    /**
     * Custom validation rule
     */
    public function custom($field, $callback, $message = null) {
        if (isset($this->data[$field]) && !$callback($this->data[$field])) {
            $this->errors[$field][] = $message ?: "{$field} failed validation";
        }
        return $this;
    }
    
    /**
     * Check if validation passed
     */
    public function isValid() {
        return empty($this->errors);
    }
    
    /**
     * Get validation errors
     */
    public function getErrors() {
        return $this->errors;
    }
    
    /**
     * Get first error for a field
     */
    public function getFirstError($field) {
        return isset($this->errors[$field]) ? $this->errors[$field][0] : null;
    }
    
    /**
     * Get all errors as flat array
     */
    public function getFlatErrors() {
        $flat = [];
        foreach ($this->errors as $field => $fieldErrors) {
            foreach ($fieldErrors as $error) {
                $flat[] = $error;
            }
        }
        return $flat;
    }
}