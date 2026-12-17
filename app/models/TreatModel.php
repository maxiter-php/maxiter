<?php
/*
The Treat model apply some treatments for you, like the escape function
return all array data with char escape.

@author Victor Béser
*/
class TreatModel
{

    public static function escape($data)
    {
        if (is_array($data)) {
            return array_map(array(__CLASS__, 'escape'), $data);
        }

        return htmlspecialchars(trim((string) $data), ENT_QUOTES, 'UTF-8');
    }

    public static function isNull(array $data, $exception = null)
    {
        if (!empty($exception)) {
            if (is_array($exception)) {
                foreach ($exception as $key) {
                    if (array_key_exists($key, $data)) {
                        unset($data[$key]);
                    }
                }
            } elseif (array_key_exists($exception, $data)) {
                unset($data[$exception]);
            }
        }

        $filtered = array_filter($data, function ($value) {
            return $value === null || empty($value);
        });

        return count($filtered) > 0;
    }

    /*
    'hash' (default) is the secure method: check it with TreatModel::verifyPassword().
    'md5' exists only for old databases and must not be used for new passwords.
    */
    public static function hash($password, $method = "hash")
    {

        $pass = htmlspecialchars(trim($password), ENT_QUOTES, 'UTF-8');
        $method = strtolower($method);
        $response = null;
        switch ($method) {
            case 'md5':
                $response = md5(trim($pass));
                break;

            case 'hash':
                $response = password_hash(trim($pass), PASSWORD_DEFAULT);
                break;

            default:
                $response = "Not a valid method! Use md5 or hash.";
                break;
        }
        return $response;

    }

    // Accepts passwords saved by TreatModel::hash(), including the old md5 ones
    public static function verifyPassword($password, $savedHash)
    {
        $savedHash = (string) $savedHash;
        $normalized = trim(htmlspecialchars(trim((string) $password), ENT_QUOTES, 'UTF-8'));

        // Old controllers applied TreatModel::escape() before TreatModel::hash()
        $escapedTwice = trim(htmlspecialchars($normalized, ENT_QUOTES, 'UTF-8'));

        foreach (array_unique(array($normalized, $escapedTwice)) as $candidate) {
            if (self::isMd5($savedHash)) {
                if (maxiter_hash_equals(strtolower($savedHash), md5($candidate))) {
                    return true;
                }
            } elseif (password_verify($candidate, $savedHash)) {
                return true;
            }
        }

        return false;
    }

    // When true, save TreatModel::hash($password) again after a valid login
    public static function needsRehash($savedHash)
    {
        return self::isMd5((string) $savedHash) || password_needs_rehash((string) $savedHash, PASSWORD_DEFAULT);
    }

    private static function isMd5($hash)
    {
        return preg_match('/^[a-f0-9]{32}$/iD', $hash) === 1;
    }

    /*
    Saves an uploaded file with a random name and returns it, or false when it is not valid.
    $extensions is the list of allowed extensions and $maxSize the optional limit in bytes.
    */
    public static function file($file, $path, $extensions, $maxSize = null) {

        if (!is_array($file) || !isset($file['name'], $file['tmp_name'], $file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
            return false;
        }

        $newFileName = maxiter_random_hex(16);
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if(!in_array($extension, array_map('strtolower', $extensions), true)) {
            return false;
        }

        if ($maxSize !== null && filesize($file['tmp_name']) > $maxSize) {
            return false;
        }

        if (!self::isSafeUpload($extension, $file['tmp_name'])) {
            return false;
        }

        if(move_uploaded_file($file['tmp_name'], $path . "$newFileName.$extension")) {
            $newFileName = "$newFileName.$extension";
            return $newFileName;
        } else {
            return false;
        }
    }

    private static function isSafeUpload($extension, $filePath)
    {
        // Files the web server could execute are refused even when allowed by mistake
        if (preg_match('/^(php\d*|phtml|phar|pht|phps|htaccess|cgi|pl|py|jsp|aspx?)$/D', $extension) === 1) {
            return false;
        }

        // The content must match the extension in the most common types
        $types = array(
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            'pdf' => 'application/pdf',
        );

        if (!isset($types[$extension]) || !class_exists('finfo')) {
            return true;
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);

        return $finfo->file($filePath) === $types[$extension];
    }

}
