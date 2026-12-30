<?php declare(strict_types=1);

namespace LORIS\new_profile;

/**
 * New_profile module. This class handles the creation of new candidates from
 * the front-end of LORIS.
 *
 * @license http://www.gnu.org/licenses/gpl-3.0.txt GPLv3
 */
class New_Profile extends \NDB_Form
{
    public $skipTemplate = true;

    /**
     * Determines whether a user can access the page. The access to tied to
     * the data_entry permission.
     *
     * @param \User $user The user whose access is being checked
     *
     * @return bool true if they have access to this page
     */
    #[\Override]
    public function isAccessibleBy(\User $user) : bool
    {
        if ($user->hasStudySite() || $user->hasCenter(\CenterID::singleton(1))) {
            return $user->hasPermission('data_entry');
        }

        return false;
    }

    /**
     * Does the setup required for this page. By default, sets up elements
     * that are common to every type of page. May be overridden by a specific
     * page or specific page type.
     *
     * @return void
     */
    function setup(): void
    {
        $factory   = \NDB_Factory::singleton();
        $db        = $factory->database();
        $config    = $factory->config();
        $user      = $factory->user();
        $startYear = $config->getSetting('startYear');
        $endYear   = $config->getSetting('endYear');
        $ageMax    = $config->getSetting('ageMax');
        $ageMin    = $config->getSetting('ageMin');
        $dobFormat = $config->getSetting('dobFormat');
        $edc       = $config->getSetting('useEDC');
        $sex       = \Utility::getSexList();

        $useRegistrationCohort = $config->settingEnabled(
            'useRegistrationCohort'
        );

        $pscidSet = "false";
        $minYear  = (isset($startYear, $ageMax)) ? $startYear - $ageMax : null;
        $maxYear  = (isset($endYear, $ageMin)) ? $endYear - $ageMin : null;

        // Get sites for the select dropdown
        $user_list_of_sites = $user->getCenterIDs();
        $site = \Utility::getSiteNameListByIDs($user_list_of_sites);

        $siteNames = \Utility::getSiteNameListByIDs(
            $user_list_of_sites,
            translate: false
        );

        // Get projects for the select dropdown
        $projList    = $user->getProjectNames();
        $cohorts     = [];
        $cohortNames = [];

        if ($useRegistrationCohort) {
            foreach ($user->getProjects() as $project) {
                $cohorts[$project->getName()]     = \Utility::getCohortsForProject(
                    $project->getId()
                );
                $cohortNames[$project->getName()] = \Utility::getCohortsForProject(
                    $project->getId(),
                    translate: false
                );
            }
        }

        $extraParameters = $db->pselect(
            "SELECT pt.ParameterTypeID, pt.Type, pt.Description,
                pcr.Required, p.Name AS Project
            FROM parameter_type pt
            JOIN parameter_type_category_rel ptcr USING (ParameterTypeID)
            JOIN parameter_type_category ptc USING (ParameterTypeCategoryID)
            JOIN parameter_candidate_rules pcr USING (ParameterTypeID)
            JOIN Project p USING (ProjectID)
            WHERE ptc.Name = 'Candidate Parameters'
                AND pcr.ShowOnRegistration = 1
            ORDER BY pt.ParameterTypeID, pt.Name",
            []
        );

        // Get setting through pscid
        $PSCIDsettings = $config->getSetting('PSCID');
        if ($PSCIDsettings['generation'] == 'user') {
            $pscidSet = "true";
        }

        $this->fieldOptions = [
            'minYear'               => $minYear,
            'maxYear'               => $maxYear,
            'dobFormat'             => $dobFormat,
            'edc'                   => $edc,
            'sex'                   => $sex,
            'pscidSet'              => $pscidSet,
            'site'                  => $site,
            'siteNames'             => $siteNames,
            'project'               => $projList,
            'useRegistrationCohort' => $useRegistrationCohort,
            'cohort'                => $cohorts,
            'cohortNames'           => $cohortNames,
            'extraParameters'       => iterator_to_array($extraParameters),
        ];
    }

    /**
     * Include additional JS files
     *
     * @return array of javascript to be inserted
     */
    function getJSDependencies(): array
    {
        $factory = \NDB_Factory::singleton();
        $baseURL = $factory->settings()->getBaseURL();
        $deps    = parent::getJSDependencies();
        return array_merge(
            $deps,
            [$baseURL . '/new_profile/js/NewProfileIndex.js']
        );
    }
}
