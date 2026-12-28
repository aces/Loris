<?php declare(strict_types=1);

namespace LORIS\AWS;

/**
 * An AWS\Client handles access to an AWS S3 service connecting
 * with credentials coming from a LORIS database
 *
 * @license http://www.gnu.org/licenses/gpl-3.0.txt GPLv3
 */
class Client
{
    protected \Aws\S3\S3Client $s3client;

    /**
     * Constructor for \LORIS\AWS\Client
     *
     * @param \NDB_Config $config The LORIS configuration used to find the
     *                            S3 endpoint or region, in addition to
     *                            AWS_ACCESS_KEY_ID and AWS_SECRET_ACCESS_KEY
     *                            being set as environment variables for the
     *                            AWS SDK.
     */
    public function __construct(protected \NDB_Config $config)
    {
        // AWS_ACCESS_KEY_ID and AWS_SECRET_ACCESS_KEY
        // should both be set as environment variables
        // for the AWS SDK
        if (getenv('AWS_ACCESS_KEY_ID') === false) {
            throw new \Exception("No AWS_ACCESS_KEY_ID defined");
        }
        if (getenv('AWS_SECRET_ACCESS_KEY') === false) {
            throw new \Exception("No AWS_SECRET_ACCESS_KEY defined");
        }
        $s3config = ['version' => '2006-03-01'];
        $endpoint = $this->setting('AWS_S3_Endpoint');
        if (is_string($endpoint) && $endpoint !== '') {
            $s3config['region']   = '';
            $s3config['endpoint'] = $endpoint;
        } else {
            $region = $this->setting('AWS_S3_Region');
            $s3config['region'] = is_string($region) ? $region : '';
        }

        $this->s3client = new \Aws\S3\S3Client($s3config);

        // Register the stream wrapper so that s3:// urls can be
        // treated as regular files.
    }

    /**
     * Return a configuration setting, or null if it is not configured.
     *
     * @param string $name The name of the setting
     *
     * @return mixed The value of the setting, or null if it is not set
     */
    private function setting(string $name): mixed
    {
        try {
            return $this->config->getSetting($name);
        } catch (\ConfigurationException $e) {
            return null;
        }
    }

    /**
     * Register an AWS stream wrapper so that s3:// urls can be treated
     * as regular files by PHP.
     *
     * @return void
     */
    public function registerStreamWrapper()
    {
        $this->s3client->registerStreamWrapper();
    }

    /**
     * Check whether or not AWS credentials are configured in the
     * environment.
     *
     * @return bool true if AWS_ACCESS_KEY_ID and AWS_SECRET_ACCESS_KEY
     *              are set.
     */
    public static function isConfigured(): bool
    {
        return getenv('AWS_ACCESS_KEY_ID') !== false
            && getenv('AWS_SECRET_ACCESS_KEY') !== false;
    }

    /**
     * Return the value of an S3 bucket configuration setting, if AWS
     * credentials are configured.
     *
     * @param \NDB_Config $config  The LORIS configuration to read from
     * @param string      $setting The name of the bucket setting
     *
     * @return string|null The configured bucket, or null if S3 is not
     *                     configured or the setting is empty.
     */
    public static function getBucket(
        \NDB_Config $config,
        string $setting
    ): ?string {
        if (!self::isConfigured()) {
            return null;
        }
        try {
            $bucket = $config->getSetting($setting);
        } catch (\ConfigurationException $e) {
            return null;
        }
        if (!is_string($bucket) || $bucket === '') {
            return null;
        }
        return $bucket;
    }

    /**
     * Split an s3://bucket/key URL into its bucket and key parts.
     *
     * @param string $url The s3:// URL to split
     *
     * @return array<string, string>|null The bucket (under the "bucket" key)
     *                                     and key (under the "key" key), or
     *                                     null if $url is not a valid s3:// URL
     */
    public static function parseS3URL(string $url): ?array
    {
        if (!preg_match('#^s3://#', $url)) {
            return null;
        }
        $parts = explode('/', substr($url, strlen('s3://')), 2);
        if (count($parts) !== 2) {
            return null;
        }
        $bucket = $parts[0];
        $key    = $parts[1];
        if ($bucket === '' || $key === '') {
            return null;
        }
        // Do not allow path traversal in an object key.
        foreach (explode('/', $key) as $piece) {
            if ($piece === '..') {
                return null;
            }
        }
        $result        = ['bucket' => $bucket];
        $result['key'] = $key;
        return $result;
    }

    /**
     * Return the bucket from an s3://bucket or s3://bucket/key URL.
     *
     * @param string $url The URL to extract the bucket from
     *
     * @return string|null The bucket name, or null if $url is not an s3:// URL
     */
    public static function bucketFromURL(string $url): ?string
    {
        if (!preg_match('#^s3://([^/]+)(/|$)#', $url, $matches)) {
            return null;
        }
        return $matches[1];
    }

    /**
     * Upload a local file to an S3 bucket.
     *
     * @param string $bucket    The bucket to upload to
     * @param string $key       The object key to upload the file as
     * @param string $localFile The local file to upload
     *
     * @return bool true if the file was uploaded
     */
    public function uploadFile(
        string $bucket,
        string $key,
        string $localFile
    ): bool {
        return $this->upload(
            $bucket,
            $key,
            ['SourceFile' => $localFile]
        );
    }

    /**
     * Upload the contents of a stream to an S3 bucket.
     *
     * @param string $bucket The bucket to upload to
     * @param string $key    The object key to upload the stream as
     * @param mixed  $body   The body of the object to upload
     *
     * @return bool true if the stream was uploaded
     */
    public function uploadStream(
        string $bucket,
        string $key,
        mixed $body
    ): bool {
        $params         = ['Bucket' => $bucket];
        $params['Key']  = $key;
        $params['Body'] = $body;
        return $this->upload($bucket, $key, $params);
    }

    /**
     * Upload an object to S3.
     *
     * @param string $bucket The bucket to upload to
     * @param string $key    The object key to upload to
     * @param array<string, mixed> $params The additional parameters for the
     *                                     S3 PutObject call
     *
     * @return bool true if the object was uploaded
     */
    private function upload(string $bucket, string $key, array $params): bool
    {
        try {
            $this->s3client->putObject(
                $params + [
                           'Bucket' => $bucket,
                           'Key'    => $key,
                          ]
            );
            return true;
        } catch (\Aws\Exception\AwsException $e) {
            error_log("S3 upload of $key failed: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Download an object from S3.
     *
     * @param string $bucket The bucket to download from
     * @param string $key    The object key to download
     *
     * @return \Aws\Result<string, mixed>|null The S3 object or null if it
     *                                          could not be downloaded
     */
    public function download(string $bucket, string $key): ?\Aws\Result
    {
        try {
            return $this->s3client->getObject(
                [
                 'Bucket' => $bucket,
                 'Key'    => $key,
                ]
            );
        } catch (\Aws\Exception\AwsException $e) {
            error_log("S3 download of $key failed: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Return a PSR-7 response which streams the S3 object identified by
     * an s3://bucket/key URL.
     *
     * @param string $url The s3:// URL of the object to serve
     *
     * @return \Psr\Http\Message\ResponseInterface|null The response, or null
     *                                                  if the URL is not an
     *                                                  s3:// URL or the
     *                                                  object could not be
     *                                                  accessed
     */
    public function downloadResponse(
        string $url
    ): ?\Psr\Http\Message\ResponseInterface {
        $s3 = self::parseS3URL($url);
        if ($s3 === null) {
            return null;
        }
        $object = $this->download($s3['bucket'], $s3['key']);
        if ($object === null) {
            return null;
        }
        $contentType = $object['ContentType'] ?? null;
        $body        = $object['Body'] ?? null;
        if (!is_string($contentType) || !$body instanceof \Psr\Http\Message\StreamInterface) {
            return null;
        }
        $filename = urlencode(basename($s3['key']));
        $headers  = ['Content-Disposition' => 'attachment; filename=' . $filename];
        $headers['Content-Type'] = $contentType;
        return new \LORIS\Http\Response($body, 200, $headers);
    }

    /**
     * Check whether or not an object exists in an S3 bucket.
     *
     * @param string $bucket The bucket to check
     * @param string $key    The object key to check for
     *
     * @return bool true if the object exists
     */
    public function fileExists(string $bucket, string $key): bool
    {
        try {
            return $this->s3client->doesObjectExist($bucket, $key);
        } catch (\Aws\Exception\AwsException $e) {
            error_log("S3 existence check of $key failed: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Delete an object from an S3 bucket.
     *
     * @param string $bucket The bucket to delete from
     * @param string $key    The object key to delete
     *
     * @return bool true if the object was deleted
     */
    public function delete(string $bucket, string $key): bool
    {
        try {
            $this->s3client->deleteObject(
                [
                 'Bucket' => $bucket,
                 'Key'    => $key,
                ]
            );
            return true;
        } catch (\Aws\Exception\AwsException $e) {
            error_log("S3 deletion of $key failed: " . $e->getMessage());
            return false;
        }
    }
}
