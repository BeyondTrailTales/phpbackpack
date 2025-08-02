<?php
/**
 * Validator Utility Class
 * 
 * Provides validation methods for API inputs
 */

namespace BeyondTrailTales\Utils;

class Validator {
    /**
     * Validate email
     */
    public static function email($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }
    
    /**
     * Validate URL
     */
    public static function url($url) {
        return filter_var($url, FILTER_VALIDATE_URL) !== false;
    }
    
    /**
     * Validate integer
     */
    public static function integer($value, $min = null, $max = null) {
        if (!is_numeric($value) || (int)$value != $value) {
            return false;
        }
        
        $value = (int)$value;
        
        if ($min !== null && $value < $min) {
            return false;
        }
        
        if ($max !== null && $value > $max) {
            return false;
        }
        
        return true;
    }
    
    /**
     * Validate float/decimal
     */
    public static function float($value, $min = null, $max = null) {
        if (!is_numeric($value)) {
            return false;
        }
        
        $value = (float)$value;
        
        if ($min !== null && $value < $min) {
            return false;
        }
        
        if ($max !== null && $value > $max) {
            return false;
        }
        
        return true;
    }
    
    /**
     * Validate string length
     */
    public static function string($value, $minLength = null, $maxLength = null) {
        if (!is_string($value)) {
            return false;
        }
        
        $length = strlen($value);
        
        if ($minLength !== null && $length < $minLength) {
            return false;
        }
        
        if ($maxLength !== null && $length > $maxLength) {
            return false;
        }
        
        return true;
    }
    
    /**
     * Validate date
     */
    public static function date($date, $format = 'Y-m-d') {
        $d = \DateTime::createFromFormat($format, $date);
        return $d && $d->format($format) === $date;
    }
    
    /**
     * Validate datetime
     */
    public static function datetime($datetime, $format = 'Y-m-d H:i:s') {
        return self::date($datetime, $format);
    }
    
    /**
     * Validate enum (in array)
     */
    public static function enum($value, array $allowed) {
        return in_array($value, $allowed, true);
    }
    
    /**
     * Validate boolean
     */
    public static function boolean($value) {
        return is_bool($value) || $value === 0 || $value === 1 || 
               $value === '0' || $value === '1' || 
               $value === 'true' || $value === 'false';
    }
    
    /**
     * Validate array
     */
    public static function array($value, $minCount = null, $maxCount = null) {
        if (!is_array($value)) {
            return false;
        }
        
        $count = count($value);
        
        if ($minCount !== null && $count < $minCount) {
            return false;
        }
        
        if ($maxCount !== null && $count > $maxCount) {
            return false;
        }
        
        return true;
    }
    
    /**
     * Validate JSON
     */
    public static function json($value) {
        if (!is_string($value)) {
            return false;
        }
        
        json_decode($value);
        return json_last_error() === JSON_ERROR_NONE;
    }
    
    /**
     * Validate latitude
     */
    public static function latitude($value) {
        return self::float($value, -90, 90);
    }
    
    /**
     * Validate longitude
     */
    public static function longitude($value) {
        return self::float($value, -180, 180);
    }
    
    /**
     * Validate phone number (basic)
     */
    public static function phone($value) {
        // Remove common formatting characters
        $cleaned = preg_replace('/[\s\-\(\)\.]+/', '', $value);
        
        // Check if it contains only digits and optional + at start
        return preg_match('/^\+?\d{7,15}$/', $cleaned);
    }
    
    /**
     * Validate alphanumeric
     */
    public static function alphanumeric($value, $allowSpaces = false) {
        $pattern = $allowSpaces ? '/^[a-zA-Z0-9\s]+$/' : '/^[a-zA-Z0-9]+$/';
        return preg_match($pattern, $value);
    }
    
    /**
     * Validate slug (URL-friendly string)
     */
    public static function slug($value) {
        return preg_match('/^[a-z0-9\-]+$/', $value);
    }
    
    /**
     * Validate file upload
     */
    public static function file($file, $maxSize = null, $allowedTypes = null) {
        if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
            return false;
        }
        
        if ($maxSize !== null && $file['size'] > $maxSize) {
            return false;
        }
        
        if ($allowedTypes !== null) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);
            
            if (!in_array($mimeType, $allowedTypes)) {
                return false;
            }
        }
        
        return true;
    }
    
    /**
     * Sanitize string
     */
    public static function sanitizeString($value) {
        return htmlspecialchars(strip_tags(trim($value)), ENT_QUOTES, 'UTF-8');
    }
    
    /**
     * Sanitize email
     */
    public static function sanitizeEmail($email) {
        return filter_var($email, FILTER_SANITIZE_EMAIL);
    }
    
    /**
     * Sanitize URL
     */
    public static function sanitizeUrl($url) {
        return filter_var($url, FILTER_SANITIZE_URL);
    }
    
    /**
     * Sanitize integer
     */
    public static function sanitizeInt($value) {
        return filter_var($value, FILTER_SANITIZE_NUMBER_INT);
    }
    
    /**
     * Sanitize float
     */
    public static function sanitizeFloat($value) {
        return filter_var($value, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
    }
}