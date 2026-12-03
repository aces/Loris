<?php declare(strict_types=1);

/**
 * Instrument_List
 *
 * PHP Version 8
 *
 * @category   Main
 * @package    Instrument_List
 * @subpackage Imaging
 * @author     Loris Team <loris.mni@bic.mni.mcgill.ca>
 * @license    http://www.gnu.org/licenses/gpl-3.0.txt GPLv3
 * @link       https://github.com/aces/Loris
 */
/**
 * The timepoint details menu
 *
 * @package behavioural
 */
namespace LORIS\instrument_list;

use \Psr\Http\Message\ServerRequestInterface;
use \Psr\Http\Server\RequestHandlerInterface;
use \Psr\Http\Message\ResponseInterface;
use LORIS\StudyEntities\Candidate\CandidateIdentifier;

/**
 * Instrument_List
 *
 * PHP Version 8
 *
 * @category   Main
 * @package    Instrument_List
 * @subpackage Imaging
 * @author     Loris Team <loris.mni@bic.mni.mcgill.ca>
 * @license    http://www.gnu.org/licenses/gpl-3.0.txt GPLv3
 * @link       https://github.com/aces/Loris
 */
class Instrument_List extends \NDB_Menu_Filter
{
    /**
     * The timepoint to which the instrument list belongs to.
     *
     * @var \TimePoint
     */
    protected $timePoint;

    /**
     * The candidate to which the instrument list belongs to.
     *
     * @var \Candidate
     */
    protected $candidate;

    /**
     * Sets the timepoint that is being accessed on this page.
     *
     * @param \TimePoint $timepoint The timepoint object.
     *
     * @return void
     */
    public function setTimePoint(\TimePoint $timepoint)
    {
        $this->timePoint = $timepoint;
    }

    /**
     * Sets the candidate that is being accessed on this page.
     *
     * @param \Candidate $candidate The candidate object.
     *
     * @return void
     */
    public function setCandidate(\Candidate $candidate)
    {
        $this->candidate = $candidate;
    }

    /**
     * Checking permissions
     *
     * @param \User $user The user whose access is being checked
     *
     * @return bool
     */
    #[\Override]
    public function isAccessibleBy(\User $user) : bool
    {
        $timePoint = $this->timePoint;
        if ($timePoint === null) {
            throw new \NotFound("Page requires a timepoint to load");
        }
        $candidate = $this->candidate;
        if ($candidate === null) {
            throw new \NotFound("Page requires a candidate to load");
        }

        //These variable are only for checking the permissions.
        return $user->hasAnyPermission(
            ['access_all_profiles', 'view_instrument_data']
        )
            || $this->timePoint->isAccessibleBy($user);
    }

    /**
     * Instrument_list overrides the page PSR15 middleware to ensure that page setup
     * is done and appropriate variables are set before the PageDecorationMiddleware
     * is called.
     *
     * Due to an unfortunate series of historical accidents, getControlPanel (which
     * depends on $this->TimePoint being valid) is called by the middleware before
     * the handler, so this needs to be done in process.
     *
     * FIXME: The longterm solution is to remove the getControlPanel call from the
     * middleware, but the few pages that use it need to be updated to properly
     * reflect their control panel in the templates in a sane way first.
     *
     * @param ServerRequestInterface  $request The incoming PSR7 request
     * @param RequestHandlerInterface $handler The PSR15 request handler when
     *                                         acting as a middleware.
     *
     * @return ResponseInterface The outgoing PSR7 response
     */
    public function process(
        ServerRequestInterface $request,
        RequestHandlerInterface $handler
    ) : ResponseInterface {
        if ($this->candidate === null || $this->timePoint === null) {
            // This shouldn't happen, the module level router verifies that
            // the candidate exists before getting here.
            throw new \LorisException("Timepoint list requires a timepoint.");
        }

        // Check imaging_browser permission, used to control imaging_browser link
        // on the instrument_list main page
        $loris = $request->getAttribute("loris");
        $perm  = false;
        if (!is_null($loris) && $loris->hasModule('imaging_browser')) {
            $user = $request->getAttribute("user");
            if ($this->candidate->getData('Entity_type') == 'Scanner') {
                $perm = $user->hasPermission('imaging_browser_phantom_allsites')
                || $user->hasCenterPermission(
                    'imaging_browser_phantom_ownsite',
                    $this->timePoint->getCenterID()
                );
            } elseif ($this->candidate->getData('Entity_type') == 'Human') {
                $perm = $user->hasPermission('imaging_browser_view_allsites')
                || $user->hasCenterPermission(
                    'imaging_browser_view_site',
                    $this->timePoint->getCenterID()
                );
            }
        }
        $this->tpl_data['imaging_browser_permission'] = $perm;

        return parent::process($request, $handler);
    }

    /**
     * GetControlPanel function
     *
     * @return string
     */
    function getControlPanel()
    {
        $controlPanel = new Instrument_List_ControlPanel(
            $this->loris,
            $this->timePoint->getSessionID()
        );
        // save possible changes from the control panel...
        $controlPanel->save();

        // display the control panel
        $html = $controlPanel->display();

        return $html;
    }

    /**
     * Setup function
     *
     * @return void
     */
    function setup()
    {
        // Don't call parent setup, we don't want it to try to run any SQL

        // set template data
        $this->tpl_data['candidate'] = $this->candidate;
        $this->tpl_data['candID']    = $this->candidate->getCandID()->value;
        $this->tpl_data['sessionID'] = $this->timePoint->getSessionID();
        $this->tpl_data['stage']     = \Utility::getStageUsingCandID(
            $this->candidate->getCandID()
        );

        // get behavioural battery for this visit (time point)
        $battery = new \NDB_BVL_Battery;
        $battery->selectBattery($this->timePoint->getSessionID());
        $listOfInstruments = $battery->getBatteryVerbose();
        // display list of instruments
        if (!empty($listOfInstruments)) {
            $user     =& \User::singleton();
            $username = $user->getUsername();
            $feedback_select_inactive = false;
            if ($user->hasPermission('bvl_feedback')) {
                $feedback_select_inactive = true;
            }

            $x            = -1;
            $prevSubgroup = null;

            $i = 0;
            foreach ($listOfInstruments as $instrument) {
                // print the sub group header row
                if ($instrument['Sub_group'] != $prevSubgroup) {
                    $x++;
                    $i = 0;
                    $this->tpl_data['instrument_groups'][$x]['title']
                        = $instrument['Sub_group'];
                }
                $prevSubgroup = $instrument['Sub_group'];

                // make an instrument status object
                $status = new \NDB_BVL_InstrumentStatus($this->loris);
                $status->select($instrument['CommentID']);

                $Ins = "instruments";

                $ins = $instrument['Full_name'];
                $this->tpl_data[$Ins][$x][$i]['fullName'] = $ins;

                $ins = $status->getDataEntryStatus();
                $this->tpl_data[$Ins][$x][$i]['dataEntryStatus'] = $ins;

                $ins = $status->getAdministrationStatus();
                $adm = "administrationStatus";
                $this->tpl_data[$Ins][$x][$i][$adm] = $ins;

                $ins = $instrument['Test_name'];
                $this->tpl_data[$Ins][$x][$i]['testName'] = $ins;

                $ins = $instrument['CommentID'];
                $this->tpl_data[$Ins][$x][$i]['commentID'] = $ins;

                $ins = \NDB_BVL_Battery::isDoubleDataEntryEnabledForInstrument(
                    $this->timePoint->getVisitLabel(),
                    strval($this->timePoint->getCohortID()),
                    $instrument['Test_name']
                );

                $this->tpl_data[$Ins][$x][$i]['isDdeEnabled'] = $ins;

                if ($ins) {
                    $ddeStatus = new \NDB_BVL_InstrumentStatus($this->loris);
                    $ddeStatus->select($instrument['DDECommentID']);

                    $ins = $instrument['DDECommentID'];
                    $this->tpl_data[$Ins][$x][$i]['ddeCommentID'] = $ins;

                    $ins = $ddeStatus->getDataEntryStatus();
                    $this->tpl_data[$Ins][$x][$i]['ddeDataEntryStatus'] =  $ins;
                }

                $ins = $instrument['isDirectEntry'];
                $this->tpl_data[$Ins][$x][$i]['isDirectEntry'] = $ins;

                $ins =  $instrument['instrument_order'];
                $this->tpl_data[$Ins][$x][$i]['instrumentOrder'] = $ins;

                // create feedback object for the time point
                $feedback = \NDB_BVL_Feedback::singleton(
                    $username,
                    null,
                    null,
                    $instrument['CommentID']
                );

                $feedback_status = $feedback->getMaxThreadStatus(
                    $feedback_select_inactive
                );

                $feedback_count = $feedback->getThreadCount();

                $this->tpl_data[$Ins][$x][$i]['feedbackCount']
                    =       (empty($feedback_count))
                             ? $feedback_status : $feedback_count;

                if (!empty($feedback_status)) {
                    $this->tpl_data[$Ins][$x][$i]['feedbackStatus']
                        = $feedback_status;
                    if ($feedback_count > 0) {
                        $this->tpl_data[$Ins][$x][$i]['feedbackColor']
                            = $feedback->getThreadColor($feedback_status);
                    }
                } else {
                    $this->tpl_data[$Ins][$x][$i]['feedbackStatus'] = "-";
                }

                $i++;
            }
        }

        $this->tpl_data['display']
            = array_merge($this->candidate->getData(), $this->timePoint->getData());

        // Ideally this would be handled by $this->timePoint->getDate but other code
        // depends on Date_visit being a string
        $dateFormatter = new \IntlDateFormatter(
            "",
            \IntlDateFormatter::SHORT,
            \IntlDateFormatter::NONE,
        );
        if (isset($this->tpl_data['display']['Date_screening'])) {
            $this->tpl_data['display']['Date_screening'] = $dateFormatter->format(
                new \DateTimeImmutable($this->tpl_data['display']['Date_screening'])
            );
        }
        if (isset($this->tpl_data['display']['Date_visit'])) {
            $this->tpl_data['display']['Date_visit'] = $dateFormatter->format(
                new \DateTimeImmutable($this->tpl_data['display']['Date_visit'])
            );
        }
        if (isset($this->tpl_data['display']['Date_approval'])) {
            $this->tpl_data['display']['Date_approval'] = $dateFormatter->format(
                new \DateTimeImmutable($this->tpl_data['display']['Date_approval'])
            );
        }
        // DoB to Derived Age
        $dob = $this->candidate->getCandidateDoB();
        if (is_string($dob) && strtotime($dob) !== false) {
            $dob_date     = new \DateTime($dob);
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
        // EDC to EDC Age
        $edc = $this->candidate->getCandidateEDC();
        if (is_string($edc) && strtotime($edc) !== false) {
            $edc_date     = new \DateTime($edc);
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

    /**
     * Used by the NDB_caller class when loading a page.
     * Call the display function of the appropriate modules feedback panel.
     *
     * @param CandidateIdentifier $candID    the value of candID
     * @param ?\SessionID         $sessionID the value of sessionID
     *
     * @return string
     */
    function getFeedbackPanel(
        CandidateIdentifier $candID,
        ?\SessionID $sessionID
    ): string {
        $feedbackPanel = new \BVL_Feedback_Panel(
            $candID,
            $sessionID,
            $this->commentID ?: null
        );
        $html          =  $feedbackPanel->display();
        return $html;
    }

    /**
     * Include the column formatter required to display the feedback link colours
     * in the candidate_list menu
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
                $baseURL . "/instrument_list/js/instrument_list_helper.js",
            ]
        );
    }

    /**
     * Generate a breadcrumb trail for this page.
     *
     * @return \LORIS\BreadcrumbTrail
     */
    public function getBreadcrumbs(): \LORIS\BreadcrumbTrail
    {
        $candid     = $this->candidate->getCandID()->value;
        $pscid      = $this->candidate->getPSCID();
        $sessionid  = $this->timePoint->getSessionID();
        $visitlabel = $this->timePoint->getVisitLabel();

        return new \LORIS\BreadcrumbTrail(
            new \LORIS\Breadcrumb(
                dgettext("candidate_list", 'Access Profile'),
                '/candidate_list'
            ),
            new \LORIS\Breadcrumb(
                dgettext("candidate_profile", "Candidate Profile")
                . " $candid / $pscid",
                "/$candid"
            ),
            new \LORIS\Breadcrumb(
                dgettext("loris", "TimePoint") . " $visitlabel",
                "/instrument_list/?candID=$candid&sessionID=$sessionid"
            )
        );
    }

    /**
     * This function can be overridden in a module's page to load the necessary
     * resources to check the permissions of a user.
     *
     * @param \User                  $user    The user to load the resources for
     * @param ServerRequestInterface $request The PSR15 Request being handled
     *
     * @return void
     */
    public function loadResources(
        \User $user, ServerRequestInterface $request
    ) : void {
        $gets      = $request->getQueryParams();
        $attribute = $request->getAttribute("CandID");
        if ($attribute !== null) {
            $candidate = \Candidate::singleton($attribute);
        } else {
            $candidate = \Candidate::singleton($gets['candID']);
        }

        $attribute = $request->getAttribute("timePoint");
        if ($attribute === null) {
            $timePoint       = \TimePoint::singleton(
                new \SessionID($gets['sessionID'])
            );
            $this->timePoint = $timePoint;
        } else {
            $this->timePoint = $attribute;
        }

        $this->candidate = $candidate;
    }
}
