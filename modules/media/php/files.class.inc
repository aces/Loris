<?php declare(strict_types=1);

namespace LORIS\media;

/**
 * Handles managing files through the /files/* endpoint of the media
 * module.
 *
 * @license http://www.gnu.org/licenses/gpl-3.0.txt GPLv3
 */
class Files extends \LORIS\Http\FilesPassthroughEndpoint
{
    /**
     * {@inheritDoc}
     *
     * @param \User $user The user accessing the file.
     *
     * @return bool
     */
    #[\Override]
    function isAccessibleBy(\User $user): bool
    {
        return $user->hasPermission('media_read');
    }

    /**
     * {@inheritDoc}
     *
     * @param \Psr\Http\Message\ServerRequestInterface $request The PSR15 Request
     *                                                          being handled
     *
     * @return \Psr\Http\Message\ResponseInterface
     */
    #[\Override]
    public function handle(\Psr\Http\Message\ServerRequestInterface $request)
    : \Psr\Http\Message\ResponseInterface
    {
        $user = \User::singleton();
        // @phan-suppress-next-line PhanUndeclaredMethod
        if (!$this->isAccessibleBy($user)) {
            return new \LORIS\Http\Response\JSON\Forbidden("Permission denied");
        }

        $url    = $request->getUri()->getPath();
        $prefix = $this->getEndpointPrefix();
        $idx    = strpos($url, $prefix);
        $file   = urldecode(substr($url, $idx + strlen($prefix)));

        $db  = $this->loris->getDatabaseConnection();
        $row = $db->pselectRow(
            "SELECT s.CenterID, m.data_dir FROM media m
             JOIN session s ON m.session_id = s.ID
             WHERE m.file_name = :file",
            ['file' => $file]
        );

        if (!$row) {
            return new \LORIS\Http\Response\JSON\NotFound("File not found");
        }

        if (!$user->hasPermission('access_all_profiles')
            && !$user->hasCenter(new \CenterID(strval($row['CenterID'])))
        ) {
            return new \LORIS\Http\Response\JSON\Forbidden(
                "Permission Denied for this site"
            );
        }

        $bucket = is_string($row['data_dir'])
            ? \LORIS\AWS\Client::bucketFromURL($row['data_dir'])
            : null;
        if ($bucket !== null
            && $request->getMethod() === 'GET'
            && \LORIS\AWS\Client::isConfigured()
        ) {
            $s3Response = (new \LORIS\AWS\Client(
                $this->loris->getConfiguration()
            ))->downloadResponse("s3://" . $bucket . "/" . $file);
            if ($s3Response !== null) {
                $this->doDownloadNotification($file);
                return $s3Response;
            }
        }

        return parent::handle($request);
    }

    /**
     * {@inheritDoc}
     *
     * @param \NDB_Config $config the LORIS configuration object to retrieve
     *                            settings from.
     *
     * @return \SplFileInfo
     */
    protected function getDownloadDirectory(\NDB_Config $config): \SplFileInfo
    {
        return new \SplFileInfo($config->getSetting("mediaPath"));
    }

    /**
     * {@inheritDoc}
     *
     * @return string
     */
    protected function getEndpointPrefix(): string
    {
        return "/files/";
    }
}
