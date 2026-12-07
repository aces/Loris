<?php declare(strict_types=1);

namespace LORIS\login;

use \Psr\Http\Message\ServerRequestInterface;
use \Psr\Http\Message\ResponseInterface;
use \LORIS\Middleware\ETagCalculator;
use \LORIS\Security\OTP\TOTP;

/**
 * POST request for authentication.
 *
 * Used to reset password.
 *
 * @category Loris
 * @package  Login
 * @author   Alizée Wickenheiser <alizee.wickenheiser@mcin.ca>
 * @license  http://www.gnu.org/licenses/gpl-3.0.txt GPLv3
 * @link     https://www.github.com/aces/Loris/
 */
class Reset extends \NDB_Page implements ETagCalculator
{
    private const RESET_REQUEST_LIMIT      = 3;
    private const TOKEN_EXPIRATION_MINUTES = 20;

    /**
     * This function will return a json object for login module.
     *
     * @param ServerRequestInterface $request The incoming PSR7 request
     *
     * @return ResponseInterface The outgoing PSR7 response
     */
    public function handle(ServerRequestInterface $request) : ResponseInterface
    {
        // Ensure POST request.
        switch ($request->getMethod()) {
        case 'POST':
            return $this->_handlePOST($request);
        default:
            return new \LORIS\Http\Response\JSON\MethodNotAllowed(
                $this->allowedMethods()
            );
        }
    }

    /**
     * Processes the values & saves to database and return a json response.
     *
     * @param ServerRequestInterface $request The incoming PSR7 request.
     *
     * @return ResponseInterface The outgoing PSR7 response
     */
    private function _handlePOST(ServerRequestInterface $request) : ResponseInterface
    {
        // Parse POST request body.
        $values = json_decode((string) $request->getBody(), true);

        if (isset($values['command'])
            && $values['command'] === 'reset'
        ) {
            // password reset request by user.
            return $this->resetPassword($request);
        }

        return new \LORIS\Http\Response\JSON\BadRequest(
            dgettext('login', 'Error')
        );
    }

    /**
     * Reset password.
     *
     * @param ServerRequestInterface $request The incoming PSR7 request.
     *
     * @return ResponseInterface The outgoing PSR7 response
     */
    function resetPassword(ServerRequestInterface $request) : ResponseInterface
    {
        $factory = \NDB_Factory::singleton();
        $db      = $factory->database();
        // Parse POST request body.
        $values = json_decode((string) $request->getBody(), true);

        // Always claim success to avoid providing user info to attackers.
        $values['success'] = 'Password reset. '
            . 'You should receive an email within a few minutes.';

        // Create the user object.
        $username = $values['username'];
        $user     = \User::factory($username);

        // Check if valid user.
        if ($user->userID) {
            $email = $user->getEmail();
            if (empty($email)) {
                return new \LORIS\Http\Response\JSON\Conflict(
                    dgettext('login', 'Not a valid user')
                );
            }

            try {
                // Check if valid email.
                if ($user->isEmailValid()) {
                    $config = \NDB_Factory::singleton()->config();

                    $stmt = $db->prepare(
                        "UPDATE users
                         SET PasswordResetRequestCount = CASE
                            WHEN PasswordResetWindowStart IS NULL
                                OR PasswordResetWindowStart <= NOW() - INTERVAL "
                                . self::TOKEN_EXPIRATION_MINUTES . " MINUTE
                            THEN 1
                            ELSE PasswordResetRequestCount + 1
                            END,
                            PasswordResetWindowStart = CASE
                            WHEN PasswordResetWindowStart IS NULL
                                OR PasswordResetWindowStart <= NOW() - INTERVAL "
                                . self::TOKEN_EXPIRATION_MINUTES . " MINUTE
                            THEN NOW()
                            ELSE PasswordResetWindowStart
                            END
                         WHERE ID = :userID
                            AND (
                                PasswordResetWindowStart IS NULL
                                OR PasswordResetWindowStart <= NOW() - INTERVAL "
                                . self::TOKEN_EXPIRATION_MINUTES . " MINUTE
                                OR PasswordResetRequestCount < :requestLimit
                            )"
                    );

                    $db->execute(
                        $stmt,
                        [
                            'userID'       => $user->userID,
                            'requestLimit' => self::RESET_REQUEST_LIMIT,
                        ],
                        ['nofetch' => 'true']
                    );

                    if ($stmt->rowCount() > 0) {
                        $passwordHash = $db->pselectOne(
                            "SELECT Password_hash FROM users WHERE ID = :id",
                            ['id' => $user->userID]
                        );

                        $key = $config->getSetting('JWTKey');

                        if (!is_string($key) || $key === '') {
                            throw new \LorisException(
                                'Missing password reset secret.'
                            );
                        }

                        $secret = hash_hmac(
                            'sha256',
                            'password-reset:' . $user->userID
                            . ':' . $passwordHash,
                            $key
                        );

                        $auth    = new TOTP($secret, 'sha256', 1);
                        $counter = $auth->getTimeCounter();

                        $resetToken = $user->userID . '.' . $counter
                            . '.' . $auth->getHash($counter);

                        // send the user an email
                        $msg_data = [];
                        $tmp      = $config->getSetting('title');
                        $title    = is_array($tmp) ? implode('', $tmp):$tmp;
                        $msg_data['study']            = $title;
                        $msg_data['realname']         = $user->getFullname();
                        $msg_data['resetpasswordurl']
                            = $factory->settings()->getBaseURL()
                            . '/login?token=' . urlencode($resetToken);

                        $locale   = $request->getAttribute('locale');
                        $language = strtolower(substr($locale, 0, 2));

                        $template = match ($language) {
                            'fr'    => 'lost_password_fr.tpl',
                            'es'    => 'lost_password_es.tpl',
                            'zh'    => 'lost_password_zh.tpl',
                            'ja'    => 'lost_password_ja.tpl',
                            'hi'    => 'lost_password_hi.tpl',
                            default => 'lost_password.tpl',
                        };
                        \Email::send($email, $template, $msg_data);
                    }
                } else {
                    error_log(
                        $_SERVER['REMOTE_ADDR']
                        . '(' . $_SERVER['HTTP_X_FORWARDED_FOR'] . ')'
                        . ' attempted to reset password for ' . $username
                    );
                    return new \LORIS\Http\Response\JSON\Conflict(
                        dgettext('login', 'Sending reset email failed.')
                    );
                }
            } catch (\LorisException $e) {
                error_log($e->getMessage());
                return new \LORIS\Http\Response\JSON\Conflict(
                    dgettext('login', 'Sending reset email failed.')
                );
            }
        }
        return new \LORIS\Http\Response\JsonResponse(
            $values
        );
    }

    /**
     * An ETagCalculator provides the ability to calculate an ETag for
     * an incoming HTTP request.
     *
     * @param ServerRequestInterface $request The incoming PSR7 request.
     *
     * @return string The value to use for the ETag header.
     */
    public function ETag(ServerRequestInterface $request): string
    {
        if ($request->getMethod() === 'POST') {
            return '';
        }
    }

    /**
     * Return an array of valid HTTP methods for this endpoint
     *
     * @return string[] Valid versions
     */
    protected function allowedMethods(): array
    {
        return [
            'POST',
        ];
    }

    /**
     * Returns true if the user has permission to access
     * the Login module
     *
     * @param \User $user The user whose access is being checked
     *
     * @return bool true if user has permission
     */
    #[\Override]
    public function isAccessibleBy(\User $user) : bool
    {
        return true;
    }
}
