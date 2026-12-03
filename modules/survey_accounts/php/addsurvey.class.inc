<?php declare(strict_types=1);

/**
 * This file implements the add_survey page which is used by the Loris
 * survey module, for creating user account/keys that are tied to a
 * CommentID and only valid for one use.
 *
 * PHP Version 8
 *
 * @category Survey
 * @package  Loris
 * @author   Dave MacFarlane <driusan@bic.mni.mcgill.ca>
 * @license  http://www.gnu.org/licenses/gpl-3.0.txt GPLv3
 * @link     https://www.github.com/aces/Loris/
 */
namespace LORIS\survey_accounts;
/**
 * The form which creates the add_survey page for the
 * Loris survey module
 *
 * @category Survey
 * @package  Loris
 * @author   Dave MacFarlane <driusan@bic.mni.mcgill.ca>
 * @license  http://www.gnu.org/licenses/gpl-3.0.txt GPLv3
 * @link     https://www.github.com/aces/Loris/
 */
class AddSurvey extends \NDB_Form
{
    /**
     * Determine whether the logged in user has access to this page.
     * Tied to data_entry
     *
     * @param \User $user The user whose access is being checked
     *
     * @return bool true if user has access to this page
     */
    #[\Override]
    public function isAccessibleBy(\User $user) : bool
    {
        return $user->hasPermission('survey_accounts_view');
    }

    /**
     * Return default values for QuickForm elements on this page
     *
     * @return array (associative) of FieldName => Default Value mapping
     */
    function _getDefaults()
    {
        $defaults = [];
        return $defaults;
    }

    /**
     * Validate that user data entered on the add survey page was correct
     *
     * @param array $values Array of values submitted on the page
     *
     * @return array Empty if no error, associative array of element with
     *               error if there was a problem with data entered.
     */
    function _validateAddSurvey($values)
    {
        $db = $this->loris->getDatabaseConnection();

        // Check that all required fields are present.
        if (!empty($values['Email']) ) {
            if (!filter_var($values['Email'], FILTER_VALIDATE_EMAIL) ) {
                return ['Email' => dgettext(
                    'survey_accounts',
                    'Email is not valid.'
                )
                ];
            }
        }
        if (!empty($values['Email']) && !empty($values['Email2'])) {
            if ($values['Email'] != $values['Email2']) {
                return ['Email2' => dgettext(
                    'survey_accounts',
                    'The email addresses do not match.'
                )
                ];
            }
        }

        if (!empty($values['Email']) && empty($values['Email2'])) {
            return ['Email2' => dgettext(
                'survey_accounts',
                'Please confirm the email address.'
            )
            ];
        }

        if (empty($values['Test_name'])) {
            return ['Test_name' => dgettext(
                'survey_accounts',
                'Please choose an instrument.'
            )
            ];
        }

        $numCandidates = $db->pselectOne(
            "SELECT COUNT(*) FROM candidate c
            JOIN candidate_identifier_types pt ON pt.Name='PSCID'
            JOIN candidate_identifiers pscid ON (pscid.CandidateID=c.ID
                AND pscid.CandidateIdentifierTypeID=pt.CandidateIdentifierTypeID)
            JOIN candidate_identifier_types ct ON ct.Name='CandID'
            JOIN candidate_identifiers candid ON (candid.CandidateID=c.ID
                AND candid.CandidateIdentifierTypeID=ct.CandidateIdentifierTypeID)
            WHERE pscid.Value=:v_PSCID
            AND candid.Value=:v_CandID AND c.Active='Y'",
            [
                'v_PSCID'  => $values['PSCID'],
                'v_CandID' => $values['CandID'],
            ]
        );
        $error         = dgettext(
            'survey_accounts',
            'PSCID and DCCID do not match or candidate does not exist.'
        );
        if ($numCandidates != 1) {
            return
              ['CandID' => $error];
        }

        if (! array_key_exists($values['VL'], \Utility::getVisitList())) {
            return ['VL' => dgettext(
                'survey_accounts',
                'You must specify a valid Visit Label.'
            )
            ];
        }

        $numSessions = $db->pselectOne(
            "SELECT COUNT(*) FROM session s
            JOIN candidate_identifier_types ct ON ct.Name='CandID'
            JOIN candidate_identifiers candid ON (candid.CandidateID=s.CandidateID
                AND candid.CandidateIdentifierTypeID=ct.CandidateIdentifierTypeID)
            WHERE candid.Value=:v_CandID
            AND UPPER(s.Visit_label)=UPPER(:v_VL)
            AND s.Active='Y'",
            [
                'v_CandID' => $values['CandID'],
                'v_VL'     => $values['VL'],
            ]
        );

        if ($numSessions != 1) {
            return [
                'VL' => dgettext('loris', "Visit")." ".
                            $values['VL']." ".
            dgettext(
                'survey_accounts',
                'does not exist for given candidate'
            ),
            ];
        }

        $projectID = $db->pselectOneInt(
            "SELECT s.ProjectID FROM session s
                JOIN candidate_identifier_types ct ON ct.Name='CandID'
                JOIN candidate_identifiers candid
                    ON (candid.CandidateID=s.CandidateID
                    AND candid.CandidateIdentifierTypeID
                    =ct.CandidateIdentifierTypeID)
            WHERE candid.Value=:v_CandID
            AND s.Visit_Label=:v_VL",
            [
                'v_CandID' => $values['CandID'],
                'v_VL'     => $values['VL']
            ]
        );

        $user = \NDB_Factory::singleton()->user();
        if (!$user->hasProject(\ProjectID::singleton($projectID))) {
            return [
                'Project' => dgettext(
                    'survey_accounts',
                    'You are not affiliated with this session\'s project'
                )
            ];
        }

        $instrument_list = $db->pselect(
            "SELECT tn.Test_name FROM flag f
            JOIN session s on s.ID = f.SessionID
            JOIN test_names tn ON tn.ID = f.TestID
            JOIN candidate_identifier_types ct ON ct.Name='CandID'
            JOIN candidate_identifiers candid ON (candid.CandidateID=s.CandidateID
                AND candid.CandidateIdentifierTypeID=ct.CandidateIdentifierTypeID)
            WHERE candid.Value=:v_CandID
            AND UPPER(s.Visit_label)=UPPER(:v_VL)
            AND s.Active='Y'",
            [
                'v_CandID' => $values['CandID'],
                'v_VL'     => $values['VL'],
            ]
        );
        $reminder        = dgettext(
            'survey_accounts',
            'already exists for given candidate for visit'
        );
        foreach ($instrument_list as $instrument) {
            if ($values['Test_name'] == $instrument['Test_name']) {
                $instrument_instance = \NDB_BVL_Instrument::factory(
                    $this->loris,
                    $instrument['Test_name']
                );
                return [
                    'Test_name' => dcngettext(
                        'loris',
                        'Instrument',
                        'Instruments',
                        1,
                        LC_MESSAGES
                    )." ".
                        $instrument_instance->getFullName().
                        " ". $reminder. " ". $values['VL'],
                ];
            }
        }
        if (!isset($_REQUEST['fire_away'])
            || ($_REQUEST['fire_away'] !== 'create_survey')
        ) {
            if (!filter_var(
                $values['Email'],
                FILTER_VALIDATE_EMAIL
            )
            ) {
                return ['Email' => dgettext(
                    'survey_accounts',
                    'Email is not valid.'
                )
                ];

            }
        }

        return [];
    }

    /**
     * Process the form submission. Data has already been validated
     * when this is called, so we only need to handle insertion into
     * the database
     *
     * @param array $values The values submitted on the page
     *
     * @return void (but as a side-effect inserts into database)
     */
    function _process($values)
    {
        $db    = $this->loris->getDatabaseConnection();
        $email = $values['Email'];
        unset($values['Email']);
        $SessionID = $db->pselectOne(
            "SELECT s.ID FROM session s
            JOIN candidate_identifier_types ct ON ct.Name='CandID'
            JOIN candidate_identifiers candid ON (candid.CandidateID=s.CandidateID
                AND candid.CandidateIdentifierTypeID=ct.CandidateIdentifierTypeID)
            WHERE candid.Value=:v_CandID AND s.Visit_label=:v_VL",
            [
                'v_CandID' => $values['CandID'],
                'v_VL'     => $values['VL'],
            ]
        );

        $InstrumentExists = $db->pselectOne(
            "SELECT 'x' FROM participant_accounts
            WHERE Test_name=:TN AND SessionID=:SID",
            [
                'TN'  => $values['Test_name'],
                'SID' => $SessionID,
            ]
        );
        if ($InstrumentExists == 'x') {
            return;
        }
        $battery = new \NDB_BVL_Battery($this->loris);
        $battery->selectBattery(
            new \SessionID($SessionID)
        );

        $commentID = $battery->addInstrument($this->loris, $values['Test_name']);

        $key = $this->_generateSurveyKey();

        $sendEmail = false;
        if (isset($_REQUEST['send_email'])) {
            $sendEmail = true;
        }
        if ($sendEmail) {
            $status = 'Sent';
        } else {
            $status = 'Created';
        }

        try {
            $db->insert(
                "participant_accounts",
                [
                    'SessionID'       => $SessionID,
                    'Test_name'       => $values['Test_name'],
                    'Status'          => $status,
                    'OneTimePassword' => $key,
                    'CommentID'       => $commentID,
                ]
            );
            $this->tpl_data['success'] = true;
        } catch (\DatabaseException $e) {
            error_log($e->getMessage());
            $this->tpl_data['success'] = false;
        }

        if ($email && ($values['send_email'] == 'true')) {
            $config   = \NDB_Config::singleton();
            $baseURL  = \NDB_Factory::singleton()->settings()->getBaseURL();
            $msg_data = [
                'study'     => $config->getSetting("title"),
                'url'       => $baseURL . '/survey.php?key=' .
                        urlencode($key),
                'EmailForm' => $values['email_dialog'],
            ];
            \Email::send($email, 'new_survey.tpl', $msg_data);
        }
    }

    /**
     * Generates a URL safe key
     *
     * @return string
     */
    function _generateSurveyKey()
    {
        $bytes = openssl_random_pseudo_bytes(8);
        return bin2hex($bytes);
    }

    /**
     * Does the setup required for this page. By default, sets up elements
     * that are common to every type of page. May be overridden by a specific
     * page or specific page type.
     *
     * @return void
     */
    function setup()
    {
        parent::setup();

        $this->redirect = "test_name=$this->name";
        $this->addBasicText("CandID", dgettext('loris', 'DCCID'));
        $this->addBasicText("PSCID", dgettext('loris', 'PSCID'));
        $this->addSelect(
            "VL",
            dgettext('loris', 'Visit Label'),
            \Utility::getVisitList()
        );
        $this->addSelect(
            "Test_name",
            dcngettext(
                'loris',
                'Instrument',
                'Instruments',
                1,
                LC_MESSAGES
            ),
            array_merge(
                ['' => ''],
                \NDB_BVL_Instrument::getDirectEntryInstrumentNamesList($this->loris)
            )
        );
        $this->addBasicText("Email", dgettext('loris', 'Email address'));
        $this->addBasicText(
            "Email2",
            dgettext('survey_accounts', 'Confirm Email address')
        );

        $this->form->addFormRule([&$this, '_validateAddSurvey']);
    }

    /**
     * Gathers JS dependecies and merge them with the parent
     *
     * @return array of javascript to be inserted
     */
    function getJSDependencies()
    {
        $factory = \NDB_Factory::singleton();
        $baseURL = $factory->settings()->getBaseURL();
        $deps    = parent::getJSDependencies();
        return array_merge(
            $deps,
            [
                $baseURL . "/survey_accounts/js/survey_accounts_helper.js",
            ]
        );
    }

    /**
     * {@inheritDoc}
     *
     * @return \LORIS\BreadcrumbTrail
     */
    #[\Override]
    public function getBreadcrumbs(): \LORIS\BreadcrumbTrail
    {
        return new \LORIS\BreadcrumbTrail(
            new \LORIS\Breadcrumb(
                dgettext("survey_accounts", "Survey Accounts"),
                "/survey_accounts/"
            ),
            new \LORIS\Breadcrumb(
                dgettext("survey_accounts", "Add Survey"),
                ""
            )
        );
    }
}

