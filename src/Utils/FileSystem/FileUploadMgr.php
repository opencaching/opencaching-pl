<?php
namespace src\Utils\FileSystem;


use src\Models\ChunkModels\UploadModel;
use RuntimeException;
use src\Utils\Generators\Uuid;

/**
 * This class is a generic handler for file uploading
 */
class FileUploadMgr
{
    /**
     * Whitelist: MIME type detected from file CONTENT => extension used on server.
     * The extension sent by the client is NEVER used (it allowed uploading *.php).
     * Files of any type not listed here are rejected.
     */
    const SAFE_EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/gif'  => 'gif',
        'image/webp' => 'webp',
        'text/plain' => 'txt',
        'audio/mpeg' => 'mp3',
    ];

    /**
     * Handle upload of files based on description in upload model
     * If error occured files are not properly uploaded!
     *
     * @param UploadModel $model
     *
     * @throws \RuntimeException on error
     * @return string|string[] - file|array of files
     */
    public static function processFileUpload(UploadModel $model){

        $uploadedFiles = self::getUploadedFiles($model);
        self::checkNumberOfFiles($model, $uploadedFiles);
        self::checkFileSizes($model, $uploadedFiles);
        $uploadedFiles = self::checkFileMimeType($model, $uploadedFiles);
        return self::saveUploadedFiles($model, $uploadedFiles);
    }

    private static function checkDir($dir)
    {
        if(!file_exists($dir)){
            // no such dir - try to create one
            if(!mkdir($dir, 0755, true)){
                throw new RuntimeException("Can't save uploaded files - wrong path.");
            }
        }

        if(!is_dir($dir)){
            throw new RuntimeException("Can't save uploaded files - wrong dir.");
        }

        if(!is_writable($dir)){
            throw new RuntimeException("Can't save uploaded files - no permissions");
        }

    }

    private static function getUploadedFiles(UploadModel $model)
    {
        $formVarName = $model->formVarName;
        $requiredFields = ['name', 'tmp_name', 'type', 'error', 'size'];
        if (!isset($_FILES[$formVarName]) || !is_array($_FILES[$formVarName])) {
            throw new RuntimeException('No files uploaded.');
        }

        $files = $_FILES[$formVarName];
        foreach ($requiredFields as $field) {
            if (!array_key_exists($field, $files)) {
                throw new RuntimeException('Invalid upload data.');
            }
        }

        $isMultiple = is_array($files['name']);
        foreach ($requiredFields as $field) {
            if (is_array($files[$field]) !== $isMultiple) {
                throw new RuntimeException('Invalid upload data.');
            }
        }

        if (!$isMultiple) {
            foreach ($requiredFields as $field) {
                $files[$field] = [$files[$field]];
            }
        }

        if (count($files['name']) === 0) {
            throw new RuntimeException('No files uploaded.');
        }

        $keys = array_keys($files['name']);
        foreach ($requiredFields as $field) {
            if (array_keys($files[$field]) !== $keys) {
                throw new RuntimeException('Invalid upload data.');
            }
        }

        $uploadedFiles = [];
        foreach ($keys as $key) {
            $uploadedFile = [
                'name' => $files['name'][$key],
                'tmp_name' => $files['tmp_name'][$key],
                'type' => $files['type'][$key],
                'error' => $files['error'][$key],
                'size' => $files['size'][$key],
            ];
            if (!is_string($uploadedFile['name']) || !is_string($uploadedFile['tmp_name'])
                || !is_string($uploadedFile['type']) || !is_int($uploadedFile['error'])
                || !is_int($uploadedFile['size'])) {
                throw new RuntimeException('Invalid upload data.');
            }
            if ($uploadedFile['error'] !== UPLOAD_ERR_OK) {
                self::checkUploadError($uploadedFile['error']);
            }
            $uploadedFiles[] = $uploadedFile;
        }

        return $uploadedFiles;
    }

    /**
     * Save files to given destination.
     * Every file gets new name based on uuid and a validated extension.
     *
     * @param string $uploadDir - dir where to store the files
     * @return string[] - array of filenames of files on server in given destination dir $this
     *                    + orginal filename as a key of each row
     */
    private static function saveUploadedFiles(UploadModel $model, array $uploadedFiles)
    {
        // first check the dir
        self::checkDir($model->getDirAtServer());

        $newFiles = [];
        $savedFiles = [];
        try {
            foreach ($uploadedFiles as $uploadedFile) {
                $extension = self::getSafeExtension($uploadedFile['type']);
                $fileName = Uuid::create() . ".$extension";
                $fullPath = $model->getDirAtServer() . '/' . $fileName;

                if (!move_uploaded_file($uploadedFile['tmp_name'], $fullPath)) {
                    throw new RuntimeException('Unable to save uploaded file.');
                }

                $savedFiles[] = $fullPath;
                $newFiles[$uploadedFile['name']] = $fileName;
            }
        } catch (RuntimeException $e) {
            foreach ($savedFiles as $savedFile) {
                @unlink($savedFile);
            }
            throw $e;
        }

        return $newFiles;
    }

    /**
     * Compare MIME type of uploaded files with allowed mime types
     *
     * allowedMimeTypes can be:
     *  - one MIME value like: image/jpeg
     *  - generic MIME like: image/*
     *  - many types separated by pipe "|" like: image/*|text/*
     *
     * @throws RuntimeException
     */
    private static function checkFileMimeType(UploadModel $model, array $uploadedFiles)
    {
        if (!class_exists(\finfo::class)) {
            throw new RuntimeException('File type validation is unavailable.');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        foreach ($uploadedFiles as &$uploadedFile) {
            $type = @$finfo->file($uploadedFile['tmp_name']);
            if (!is_string($type) || !self::compareMimeType($type, $model->allowedTypesRegex)) {
                throw new RuntimeException('Uploaded file content has an unsupported type.');
            }

            if (strpos($type, 'image/') === 0) {
                $imageInfo = @getimagesize($uploadedFile['tmp_name']);
                $imageTypes = [
                    'image/gif' => IMAGETYPE_GIF,
                    'image/jpeg' => IMAGETYPE_JPEG,
                    'image/png' => IMAGETYPE_PNG,
                    'image/webp' => IMAGETYPE_WEBP,
                ];
                if (!$imageInfo || !isset($imageTypes[$type]) || $imageInfo[2] !== $imageTypes[$type]) {
                    throw new RuntimeException('Uploaded file is not a supported image.');
                }
            }

            $uploadedFile['type'] = $type;
        }
        unset($uploadedFile);

        return $uploadedFiles;
    }

    /**
     * Compare given mime type to given mime types -
     * matches also generic mime types like image/* or text/*
     *
     * "Multipattern" is also acceptable: image/*|text/*
     *
     * @param string $type
     * @param string $pattern
     * @return boolean true if patern matches type
     */
    private static function compareMimeType($type, $pattern){
        $patterns = explode('|', $pattern);
        foreach ($patterns as $mime){
            $typeParts = explode('/', $type);
            $mimeParts = explode('/', $mime);
            if (count($typeParts) !== 2 || count($mimeParts) !== 2) {
                continue;
            }

            // check the first partof mime: for examle "image" or "text"
            if($typeParts[0] != $mimeParts[0]){
                // not matched
                continue;
            }

            if($mimeParts[1] == '*'){
                // type matched!
                return true;
            }

            if($mimeParts[1] == $typeParts[1]){
                // second part matched = same mime type
                return true;
            }
        }
        return false; // pattern not matched
    }

    private static function checkNumberOfFiles(UploadModel $model, array $uploadedFiles)
    {
        $uploadedFilesNumber = count($uploadedFiles);
        if ($uploadedFilesNumber > $model->maxFilesNumber) {
            throw new RuntimeException("Too many file uploaded at once: $uploadedFilesNumber > {$model->maxFilesNumber}");
        }
    }

    /**
     * Check size of all uploaded files
     *
     * @throws RuntimeException - if any file is too large
     */
    private static function checkFileSizes(UploadModel $model, array $uploadedFiles)
    {
        foreach ($uploadedFiles as $uploadedFile) {
            if (!is_uploaded_file($uploadedFile['tmp_name'])) {
                throw new RuntimeException('Invalid uploaded file.');
            }
            $size = filesize($uploadedFile['tmp_name']);
            if ($size === false) {
                throw new RuntimeException('Unable to read uploaded file.');
            }
            if($size > $model->maxFileSize){
                throw new RuntimeException("Too large file uploaded: $size > {$model->maxFileSize}.");
            }
        }
    }

    /**
     * Check general upload errors
     *
     * @throws RuntimeException
     */
    private static function checkUploadError($error)
    {
        switch ($error) {
            case UPLOAD_ERR_OK:
                return;
            case UPLOAD_ERR_NO_FILE:
                throw new RuntimeException('No file sent.');
            case UPLOAD_ERR_INI_SIZE:
                throw new RuntimeException('Exceeded server filesize limit.');
            case UPLOAD_ERR_FORM_SIZE:
                throw new RuntimeException('Exceeded form filesize limit.');
            default:
                throw new RuntimeException('Unknown error.');
        }
    }

    /**
     * Return the server-side extension for given (detected) MIME type
     */
    private static function getSafeExtension(string $mimeType): string
    {
        if (!isset(self::SAFE_EXTENSIONS[$mimeType])) {
            throw new RuntimeException("Not allowed file type: $mimeType");
        }
        return self::SAFE_EXTENSIONS[$mimeType];
    }
}
