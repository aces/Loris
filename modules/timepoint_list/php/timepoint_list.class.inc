<?php declare(strict_types=1);

/**
 * The timepoint list menu
 *
 * PHP Version 8
 *
 * @category Main
 * @package  Timepoint_List
 * @author   Loris Team <loris.mni@bic.mni.mcgill.ca>
 * @license  Loris license
 * @link     https://www.github.com/aces/Loris/
 */
namespace LORIS\timepoint_list;
use \Psr\Http\Message\ServerRequestInterface;
use \Psr\Http\Message\ResponseInterface;
use \Psr\Http\Server\RequestHandlerInterface;
use LORIS\StudyEntities\Candidate\CandidateIdentifier;

/**
 * The timepoint list menu
 *
 * PHP Version 8
 *
 * @category Main
 * @package  Timepoint_List
 * @author   Loris Team <loris.mni@bic.mni.mcgill.ca>
 * @license  Loris license
 * @link     https://www.github.com/aces/Loris/
 */
class Timepoint_List extends \NDB_Menu
{
    public $skipTemplate = true;

    protected $candID;

    /**
     * Overloading this method to allow access to timepoint list
     *
     * @param \User $user The user whose access is being checked
     *
     * @return bool
     */
    #[\Override]
    function isAccessibleBy(\User $user) : bool
    {
        $candidate = \Candidate::singleton($this->candID);

        // check user permissions
        return $user->hasPermission('access_all_profiles')
            || ($user->hasPermission('data_entry')
                && $candidate->isAccessibleBy($user));
    }

    /**
     * Handle an incoming HTTP request. The timepoint_list overrides the default
     * handler to populate the CandID field for the page class.
     *
     * @param ServerRequestInterface  $request The incoming PSR7 request
     * @param RequestHandlerInterface $handler The PSR15 handler.
     *
     * @return ResponseInterface The outgoing PSR7 response
     */
    public function process(
        ServerRequestInterface $request,
        RequestHandlerInterface $handler
    ) : ResponseInterface {
        // FIXME: At some point this class and related classes should use a
        // Candidate object rather than passing a CandID around.
        $this->candID = strval($request->getAttribute('CandID'));
        return parent::process($request, $handler);
    }

    /**
     * Setup function
     *
     * @return void
     */
    function setup(): void
    {
        // create candidate object
        $candidate = \Candidate::singleton($this->candID);

        $candidateData = $candidate->getData();
        $candidateData['SexLabel']          = dgettext(
            "sex",
            strval($candidateData['Sex'] ?? '')
        );
        $candidateData['ProjectTitleLabel'] = dgettext(
            "Project",
            strval($candidateData['ProjectTitle'] ?? '')
        );

        $this->tpl_data['candID']    = $this->candID;
        $this->tpl_data['PSCID']     = $candidate->getPSCID();
        $this->tpl_data['candidate'] = $candidateData;
        // convert DoB date to age and months and rename it to Derived Age
        $dob = $candidateData;
        if (isset($dob['DoB']) && is_string($dob['DoB'])) {
            $dob_date = date_create_from_format('Y-m-d', $dob['DoB']);
            if ($dob_date !== false) {
                $current_date = new \DateTime();
                $dob_year     = abs($current_date->diff($dob_date)->y);
                $dob_month    = abs($current_date->diff($dob_date)->m);
                $dob_age      = sprintf(
                    dgettext("loris", "%d y / %d m"),
                    $dob_year,
                    $dob_month,
                );
                $this->tpl_data['dob_age'] = $dob_age;
            }

        }
        // convert EDC date to age and months and rename it to EDC Age
        $edc = $candidateData;
        if (isset($edc['EDC']) && is_string($edc['EDC'])) {
            $edc_date = date_create_from_format('Y-m-d', $edc['EDC']);
            if ($edc_date !== false) {
                $current_date = new \DateTime();
                $edc_year     = abs($current_date->diff($edc_date)->y);
                $edc_month    = abs($current_date->diff($edc_date)->m);
                $edc_age      = sprintf(
                    dgettext("loris", "%d y / %d m"),
                    $edc_year,
                    $edc_month,
                );
                $this->tpl_data['edc_age'] = $edc_age;
            }
        }
        $listOfSessionIDs = $candidate->getListOfTimePoints();

        $user     = \User::singleton();
        $username = $user->getUsername();

        $feedback_select_inactive = false;
        if ($user->hasPermission('bvl_feedback')) {
            $feedback_select_inactive = true;
        }

        $listOfTimePoints = array_map(
            function ($sessionID) {
                return \TimePoint::singleton(
                    new \SessionID(strval($sessionID)),
                );
            },
            $listOfSessionIDs,
        );
        $listOfTimePoints = array_filter(
            $listOfTimePoints,
            function ($timePoint) use ($user) {
                return $timePoint->isAccessibleBy($user)
                    || $user->hasPermission('access_all_profiles');
            }
        );

        $dateFormatter = new \IntlDateFormatter(
            "",
            \IntlDateFormatter::SHORT,
            \IntlDateFormatter::NONE
        );

        /*
         * List of visits
         */
        $x = 0;

        foreach ($listOfTimePoints as $timePoint) {
            $sessionID = $timePoint->getSessionID();

            // get the first date of visit in order to
            // turn on the future time points bit if we have a date of visit
            $dateOfVisit = $timePoint->getDateOfVisit();
            if (!empty($dateOfVisit)) {
                if (empty($firstDateOfVisit)) {
                    $firstDateOfVisit = $dateOfVisit;
                }
            }

            // get timepoint data
            $this->tpl_data['timePoints'][$x]
                = $timePoint->getData();
            $timePointData =& $this->tpl_data['timePoints'][$x];

            $timePointData['VisitLabel']        = dgettext(
                "visit",
                strval($timePointData['Visit_label'] ?? '')
            );
            $timePointData['CohortTitleLabel']  = dgettext(
                "cohort",
                strval($timePointData['CohortTitle'] ?? '')
            );
            $timePointData['SiteNameLabel']     = dgettext(
                "psc",
                strval($timePointData['SiteName'] ?? '')
            );
            $timePointData['ProjectNameLabel']  = dgettext(
                "Project",
                strval($timePointData['ProjectName'] ?? '')
            );
            $timePointData['CurrentStageLabel'] = dgettext(
                "loris",
                strval($timePointData['Current_stage'] ?? '')
            );
            $timePointData['currentStage']      = strval(
                $timePointData['Current_stage'] ?? ''
            );
            $timePointData['realName']          = $timePointData['Real_name'] ?? '';

            // get current status
            $timePointData['currentStatus']      = $timePoint->getCurrentStatus();
            $timePointData['currentStatusLabel'] = dgettext(
                "loris",
                strval($timePointData['currentStatus'] ?? '')
            );
            // get current date
            $curDate = $timePoint->getCurrentDate();
            if ($curDate != null) {
                $curDate = new \DateTimeImmutable($curDate);
            }
            $timePointData['currentDate']
                = $curDate != null ? $dateFormatter->format($curDate) : null;

            // create feedback object for the time point
            $feedback = \NDB_BVL_Feedback::singleton(
                $username,
                null,
                $sessionID
            );

            $feedback_status = $feedback->getMaxThreadStatus(
                $feedback_select_inactive
            );

            $feedback_count = $feedback->getThreadCount();

            $timePointData['feedbackCount'] = (empty($feedback_count))
                ? $feedback_status
                : $feedback_count;

            $timePointData['feedbackStatus']      = $feedback_status;
            $timePointData['feedbackStatusLabel'] = dgettext(
                "timepoint_list",
                strval($feedback_status)
            );

            $timePointData['feedbackColor']
                = $feedback->getThreadColor($feedback_status);

            if (!in_array(
                $timePoint->getCurrentStage(),
                [
                    null,
                    'Not Started',
                    'Visit',
                    'Screening',
                ]
            )
            ) {
                // for static stages, don't bother showing current status
                $timePointData['staticStage'] = true;

                // get the outcome data
                $outcomeStage
                    = $this->_determinePreviousStage($sessionID);

                $getStatusMethod = 'get'.$outcomeStage.'Status';

                $getDateMethod = 'getDateOf'.$outcomeStage;

                // set the template data
                $timePointData['outcomeStage'] = $outcomeStage;

                if (method_exists($timePoint, $getStatusMethod)) {
                    $timePointData['outcomeStatus']
                        = $timePoint->$getStatusMethod();
                }
                if (method_exists($timePoint, $getDateMethod)) {
                    $timePointData['outcomeDate']
                        = $timePoint->$getDateMethod();
                }
            }

            $timePointData['language'] = $timePoint->getLanguage();

            $timePointData['scanDone']       = $timePoint->isScanDone();
            $timePointData['BVLQCTypeLabel'] = dgettext(
                "timepoint_list",
                strval($timePointData['BVLQCType'] ?? '')
            );

            $x++;
        } // end list

        /*
         * List of future visits
         */
        if (isset($firstDateOfVisit)) {
            $timePoint = \TimePoint::singleton(
                new \SessionID(strval($listOfSessionIDs[0]))
            );

            $this->tpl_data['CohortID'] = $timePoint->getCohortID();

        } // end list

        $this->tpl_data['actions'] = [
            'hasCandidateParameterAccess' => $user->hasAnyPermission(
                [
                    'candidate_parameter_view',
                    'candidate_parameter_edit',
                ]
            ),
            'isDataEntryPerson'           => $user->hasCenterPermission(
                "data_entry",
                $candidate->getCenterID()
            ),
            'isImagingPerson'             => $user->hasAnyPermission(
                [
                    'imaging_browser_view_site',
                    'imaging_browser_view_allsites',
                    'imaging_browser_phantom_allsites',
                    'imaging_browser_phantom_ownsite',
                ]
            ),
        ];
    }

    /**
     * Display the React page or its JSON data source.
     *
     * @return string
     */
    #[\Override]
    function display(): string
    {
        if ($this->format === 'json') {
            return $this->toJSON();
        }
        return '';
    }

    /**
     * Return the data required to render the timepoint list.
     *
     * @return array
     */
    function toArray(): array
    {
        $candidate  = $this->tpl_data['candidate'];
        $timePoints = array_map(
            function (array $timePoint): array {
                $language = $timePoint['language'];
                return [
                    'BVLQCExclusion'      => $timePoint['BVLQCExclusion'] ?? null,
                    'BVLQCStatus'         => $timePoint['BVLQCStatus'] ?? null,
                    'BVLQCType'           => $timePoint['BVLQCType'] ?? null,
                    'BVLQCTypeLabel'      => $timePoint['BVLQCTypeLabel'],
                    'CohortTitleLabel'    => $timePoint['CohortTitleLabel'],
                    'CurrentStageLabel'   => $timePoint['CurrentStageLabel'],
                    'ProjectNameLabel'    => $timePoint['ProjectNameLabel'],
                    'SessionID'           => $timePoint['SessionID'],
                    'SiteNameLabel'       => $timePoint['SiteNameLabel'],
                    'Submitted'           => $timePoint['Submitted'] ?? null,
                    'VisitLabel'          => $timePoint['VisitLabel'],
                    'currentDate'         => $timePoint['currentDate'],
                    'currentStage'        => $timePoint['currentStage'],
                    'currentStatusLabel'  => $timePoint['currentStatusLabel'],
                    'feedbackColor'       => $timePoint['feedbackColor'],
                    'feedbackCount'       => $timePoint['feedbackCount'],
                    'feedbackStatusLabel' => $timePoint['feedbackStatusLabel'],
                    'language'            => [
                        'label' => $language->label,
                    ],
                    'realName'            => $timePoint['realName'],
                    'scanDone'            => $timePoint['scanDone'],
                    'staticStage'         => $timePoint['staticStage'] ?? false,
                ];
            },
            $this->tpl_data['timePoints'] ?? []
        );

        return [
            'candID'     => strval($this->tpl_data['candID']),
            'candidate'  => [
                'DisplayParameters' => $candidate['DisplayParameters'] ?? [],
                'ProjectTitleLabel' => $candidate['ProjectTitleLabel'] ?? '',
                'SexLabel'          => $candidate['SexLabel'] ?? '',
            ],
            'dobAge'     => $this->tpl_data['dob_age'] ?? '',
            'edcAge'     => $this->tpl_data['edc_age'] ?? '',
            'timePoints' => $timePoints,
            'actions'    => $this->tpl_data['actions'],
        ];
    }

    /**
     * Return the data required to render the timepoint list as JSON.
     *
     * @return string
     */
    #[\Override]
    function toJSON(): string
    {
        return json_encode($this->toArray());
    }

    /**
     * Return the JavaScript dependencies for the React page.
     *
     * @return array
     */
    #[\Override]
    function getJSDependencies(): array
    {
        $factory = \NDB_Factory::singleton();
        $baseURL = $factory->settings()->getBaseURL();

        return array_merge(
            parent::getJSDependencies(),
            [$baseURL . '/timepoint_list/js/timepointList.js']
        );
    }

    /**
     * Determining Previous Stage
     *
     * @param \SessionID $sessionID that refers to this TimePoint
     *
     * @return string
     */
    function _determinePreviousStage(\SessionID $sessionID): string
    {
        // create timepoint object
        $timePoint = \TimePoint::singleton($sessionID);

        // outcome stage is the last stage
        //(approval || visit || screening || not started, in that order)
        // with a non-null status
        if ($timePoint->getData('Approval') != null) {
            return  'Approval';
        } elseif ($timePoint->getData('Visit') != null) {
            return  'Visit';
        } elseif ($timePoint->getData('Screening') != null) {
            return  'Screening';
        }
        return  'Not Started';
    }

    /**
     * Used by the NDB_caller class when loading a page.
     * Call the display function of the appropriate modules feedback panel.
     *
     * @param CandidateIdentifier $candID candID
     *
     * @return string
     */
    function getFeedbackPanel(CandidateIdentifier $candID): string
    {
        return (new \BVL_Feedback_Panel($candID))->display();
    }

    /**
     * Generate a breadcrumb trail for this page.
     *
     * @return \LORIS\BreadcrumbTrail
     */
    public function getBreadcrumbs(): \LORIS\BreadcrumbTrail
    {
        $candid = $this->tpl_data['candID'];
        $pscid  = $this->tpl_data['PSCID'];

        return new \LORIS\BreadcrumbTrail(
            new \LORIS\Breadcrumb(
                dgettext("candidate_list", 'Access Profile'),
                '/candidate_list'
            ),
            new \LORIS\Breadcrumb(
                dgettext("candidate_profile", "Candidate Profile")
                . " $candid / $pscid",
                "/$candid"
            )
        );
    }
}
