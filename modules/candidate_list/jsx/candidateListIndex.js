import {createRoot} from 'react-dom/client';
import React, {Component} from 'react';
import PropTypes from 'prop-types';

import Loader from 'Loader';
import RecordTable from 'jsx/table/RecordTable';
import Icon from 'jsx/Icon';
import Modal from 'Modal';

import fetchDataStream from 'jslib/fetchDataStream';
import OpenProfileForm from './openProfileForm';
import NewProfileForm from '../../new_profile/jsx/NewProfileForm';

import i18n from 'I18nSetup';
import {withTranslation} from 'react-i18next';

import jaStrings from '../locale/ja/LC_MESSAGES/candidate_list.json';
import hiStrings from '../locale/hi/LC_MESSAGES/candidate_list.json';
import frStrings from '../locale/fr/LC_MESSAGES/candidate_list.json';
import zhStrings from '../locale/zh/LC_MESSAGES/candidate_list.json';

const DEFAULT_SORT = [{name: 'pscid', ascending: true}];

/**
 * A candidate's age in whole years today, from a YYYY-MM-DD or YYYY-MM
 * date of birth
 *
 * @param {string} dob - the date of birth
 * @return {number|null} the age, or null without a date of birth
 */
function ageOf(dob) {
  if (!dob) {
    return null;
  }
  const [year, month, day = 1] = dob.split('-').map(Number);
  const today = new Date();
  const birthdayPassed = today.getMonth() + 1 > month
    || (today.getMonth() + 1 === month && today.getDate() >= day);
  return today.getFullYear() - year - (birthdayPassed ? 0 : 1);
}

/**
 * Candidate List
 *
 * Main module component rendering the candidate list and open profile form
 *
 * @author Dave MacFarlane
 * @author Cécile Madjar *
 */
class CandidateListIndex extends Component {
  /**
   * @constructor
   * @param {object} props - React Component properties
   */
  constructor(props) {
    super(props);

    this.state = {
      data: [],
      error: false,
      isLoaded: false,
      fieldOptions: {},
      show: {profileForm: false},
    };

    this.fetchData = this.fetchData.bind(this);

    this.dateFormatter = new Intl.DateTimeFormat(
      loris.user.langpref.replace('_', '-'),
      {
        style: 'short',
        timeZone: 'UTC',

      }
    );
  }

  /**
   * Show
   *
   * @param {string} state
   */
  show(state) {
    let show = this.state.show;
    show[state] = true;
    this.setState({show});
  }

  /**
   * Hide
   *
   * @param {string} state
   */
  hide(state) {
    let show = this.state.show;
    show[state] = false;
    this.setState({show});
  }

  /**
   * Called by React when the component has been rendered on the page.
   */
  componentDidMount() {
    fetch(loris.BaseURL+'/candidate_list/options',
      {credentials: 'same-origin'}).then(
      (resp) => resp.json()
    ).then(
      (json) => {
        this.setState({
          fieldOptions: json,
        });
      }
    );

    this.fetchData();
  }

  /**
   * Turns a row from the data stream into a candidate record
   *
   * @param {array} row - the row, in the order the provisioner queries it
   * @return {object}
   */
  toRecord(row) {
    const [
      pscid, dccid, visitLabel, site, cohort, entityType, scanDone,
      participantStatus, dob, dateRegistered, sex, visitCount, feedback,
      project, siteAlias, edc,
    ] = row;
    return {
      pscid, dccid, site, entityType, scanDone,
      visitLabel: visitLabel ? visitLabel.split(',') : [],
      cohort: cohort ? cohort.split(',') : [],
      participantStatus, dob, dateRegistered, sex, visitCount, feedback,
      project, siteAlias, edc,
    };
  }

  /**
   * Retrieve data from the provided URL and save it in state
   * Additionally add hiddenHeaders to global loris variable
   * for easy access by columnFormatter.
   *
   * @return {object}
   */
  fetchData() {
    const rows = [];
    fetchDataStream(this.props.dataURL,
      (row) => rows.push(this.toRecord(row)),
      () => this.setState({data: rows}),
      () => this.setState({data: rows, isLoaded: true}),
    );
  }

  /**
   * Builds the table's columns, actions and views for a set of field
   * options. Called again only when the options change.
   *
   * @param {object} options - field options from /candidate_list/options
   * @return {object}
   */
  tableConfig(options) {
    const {t, baseURL, betaProfileLink} = this.props;
    const formatDate = (value) => value
      ? this.dateFormatter.format(new Date(value)) : '';
    const participantTones = {
      'Active': 'success',
      'Complete': 'info',
      'Incomplete': 'warning',
      'Unsure': 'warning',
      'Requiring Further Investigation': 'warning',
      'Not Responding': 'warning',
    };
    const feedbackTones = {
      '1': 'danger', '2': 'warning', '3': 'success', '4': 'info',
    };
    const feedbackOptions = {
      '0': t('None', {ns: 'loris'}),
      '1': t('Opened', {ns: 'candidate_list'}),
      '2': t('Answered', {ns: 'candidate_list'}),
      '3': t('Closed', {ns: 'candidate_list'}),
      '4': t('Comment', {ns: 'candidate_list'}),
    };
    const profileURL = (dccid) => betaProfileLink
      ? baseURL + '/candidate_profile/' + dccid + '/'
      : baseURL + '/' + dccid + '/';

    const columns = [
      {
        name: 'pscid',
        label: t('PSCID', {ns: 'loris'}),
        sticky: true,
        type: 'id',
        value: (c) => c.pscid,
        filter: {type: 'text'},
      },
      {
        name: 'dccid',
        label: t('DCCID', {ns: 'loris'}),
        type: 'id',
        value: (c) => c.dccid,
        filter: {type: 'text'},
      },
      {
        name: 'visitLabel',
        label: t('Visit Label', {ns: 'loris'}),
        value: (c) => c.visitLabel,
        hidden: true,
        filter: {
          type: 'multiselect',
          options: options.visitlabel,
        },
      },
      {
        name: 'site',
        label: t('Site', {ns: 'loris', count: 1}),
        value: (c) => c.site,
        short: (c) => c.siteAlias,
        relation: 'place',
        groupable: true,
        filter: {type: 'multiselect', options: options.site},
      },
      {
        name: 'cohort',
        label: t('Cohort', {ns: 'loris', count: 1}),
        value: (c) => c.cohort,
        relation: 'people',
        groupable: true,
        filter: {type: 'multiselect', options: options.cohort},
      },
      {
        name: 'entityType',
        label: t('Entity Type', {ns: 'loris'}),
        value: (c) => c.entityType,
        tag: {Human: 'blue', Scanner: 'teal'},
        groupable: true,
        filter: {type: 'select', options: options.entitytype},
      },
      {
        name: 'scanDone',
        label: t('Scan Done', {ns: 'loris'}),
        type: 'yes-no',
        value: (c) => c.scanDone,
        groupable: true,
        format: (scanDone) => scanDone === 'Y' && (
          <span role="img" aria-label={t('Yes', {ns: 'loris'})}>
            <Icon name="check" />
          </span>
        ),
        link: (scanDone, c) => scanDone === 'Y'
          ? baseURL + '/imaging_browser/?PSCID=' + c.pscid : undefined,
        filter: {
          type: 'select',
          options: {'Y': t('Yes', {ns: 'loris'}), 'N': t('No', {ns: 'loris'})},
        },
      },
      {
        name: 'participantStatus',
        label: t('Participant Status', {ns: 'loris'}),
        value: (c) => c.participantStatus,
        tag: participantTones,
        groupable: true,
        filter: {type: 'select', options: options.participantstatus},
      },
      {
        name: 'DoB',
        label: t('DoB', {ns: 'loris'}),
        type: 'date',
        value: (c) => c.dob,
        display: formatDate,
        groupable: true,
        filter: {type: 'date-range'},
      },
      {
        name: 'age',
        label: t('Age', {ns: 'loris'}),
        type: 'number',
        hidden: true,
        value: (c) => ageOf(c.dob),
      },
      {
        name: 'Date_registered',
        label: t('Date of registration', {ns: 'loris'}),
        type: 'date',
        value: (c) => c.dateRegistered,
        display: formatDate,
        groupable: true,
        filter: {type: 'date-range'},
      },
      {
        name: 'sex',
        label: t('Sex', {ns: 'loris'}),
        value: (c) => c.sex,
        tag: true,
        groupable: true,
        filter: {type: 'select', options: options.Sex},
      },
      {
        name: 'visitCount',
        label: t('Visit Count', {ns: 'candidate_list'}),
        type: 'number',
        value: (c) => c.visitCount,
        filter: {type: 'numeric'},
      },
      {
        name: 'feedback',
        label: t('Feedback', {ns: 'loris'}),
        value: (c) => c.feedback,
        groupable: true,
        display: (feedback) => feedback === '0'
          ? '' : feedbackOptions[feedback],
        tag: feedbackTones,
        filter: {type: 'select', options: feedbackOptions},
      },
      {
        name: 'project',
        label: t('Project', {ns: 'loris', count: 1}),
        value: (c) => c.project,
        relation: 'study',
        groupable: true,
        filter: {type: 'select', options: options.project},
      },
    ];

    if (options.useedc === 'true') {
      columns.push({
        name: 'edc',
        label: t('EDC', {ns: 'loris'}),
        type: 'date',
        value: (c) => c.edc,
        display: formatDate,
        filter: {type: 'date'},
      });
    }

    const actions = [
      {
        name: 'openProfile',
        label: t('Open Profile', {ns: 'candidate_list'}),
        onClick: () => this.show('profileForm'),
        show: !this.props.hasPermission('access_all_profiles'),
      },
      {
        name: 'newProfile',
        label: t('New Profile', {ns: 'candidate_list'}),
        show: this.props.hasPermission('data_entry'),
        primary: true,
        icon: 'addPerson',
        renderForm: (close) => (
          <NewProfileForm
            dataURL={`${baseURL}/new_profile/?format=json`}
            onCreated={() => {
              close();
              this.fetchData();
            }}
          />
        ),
      },
    ];

    const recordActions = [
      {
        name: 'profile',
        label: t('Open profile', {ns: 'candidate_list'}),
        onClick: (candidate) => {
          window.location.href = profileURL(candidate.dccid);
        },
      },
      {
        name: 'imaging',
        label: t('View imaging', {ns: 'candidate_list'}),
        show: (candidate) => candidate.scanDone === 'Y',
        onClick: (candidate) => {
          window.location.href = baseURL + '/imaging_browser/?PSCID='
            + candidate.pscid;
        },
      },
    ];

    const recordLayout = {
      title: 'pscid',
      icon: 'person',
      facts: ['dccid', 'age', 'sex'],
      key: ['site', 'participantStatus'],
      sections: [
        {
          label: t('Visits', {ns: 'candidate_list'}),
          icon: 'calendar',
          steps: 'visitLabel',
          count: 'visitCount',
          fields: ['scanDone', 'Date_registered', 'edc'],
        },
        {
          label: t('Study', {ns: 'candidate_list'}),
          icon: 'flask',
          fields: ['project', 'cohort'],
        },
        {
          label: t('Participant', {ns: 'candidate_list'}),
          icon: 'idCard',
          withOverview: true,
          fields: ['DoB', 'entityType', 'feedback'],
        },
      ],
    };

    const views = [
      {
        id: 'scanned',
        name: t('Scanned', {ns: 'candidate_list'}),
        state: {filters: {scanDone: {value: 'Y', exactMatch: true}}},
      },
      {
        id: 'bySite',
        name: t('By site', {ns: 'candidate_list'}),
        state: {groupBy: 'site'},
      },
    ];

    return {columns, actions, recordActions, recordLayout, views};
  }

  /**
   * Renders the React component.
   *
   * @return {JSX} - React markup for the component
   */
  render() {
    // If error occurs, return a message.
    // XXX: Replace this with a UI component for 500 errors.
    if (this.state.error) {
      return <h3>An error occurred while loading the page.</h3>;
    }

    // Waiting for async data to load
    if (!this.state.isLoaded) {
      return <Loader/>;
    }

    const options = this.state.fieldOptions;
    if (this.configOptions !== options) {
      this.configOptions = options;
      this.config = this.tableConfig(options);
    }
    const {
      columns, actions, recordActions, recordLayout, views,
    } = this.config;
    const {t} = this.props;

    // Open profile modal window
    const profileForm = (
      <Modal
        title={this.props.t('Open Profile', {ns: 'candidate_list'})}
        show={this.state.show.profileForm}
        onClose={() => {
          this.hide('profileForm');
        }}
        onClick={this.openProfile}
      >
        <OpenProfileForm betaProfileLink={this.props.betaProfileLink} />
      </Modal>
    );

    return (
      <div>
        {profileForm}
        <RecordTable
          name="candidateList"
          title={t('Candidates', {ns: 'candidate_list'})}
          records={this.state.data}
          columns={columns}
          recordKey={(c) => c.dccid}
          actions={actions}
          recordActions={recordActions}
          recordLayout={recordLayout}
          views={views}
          selectable
          fill
          csv={{filename: 'candidates'}}
          defaultSort={DEFAULT_SORT}
        />
      </div>
    );
  }
}

CandidateListIndex.propTypes = {
  dataURL: PropTypes.string.isRequired,
  hasPermission: PropTypes.func.isRequired,
  betaProfileLink: PropTypes.string,
  baseURL: PropTypes.string,
  // Provided by withTranslation HOC
  t: PropTypes.func,
};

window.addEventListener('load', () => {
  const args = QueryString.get();
  i18n.addResourceBundle('ja', 'candidate_list', jaStrings);
  i18n.addResourceBundle('hi', 'candidate_list', hiStrings);
  i18n.addResourceBundle('fr', 'candidate_list', frStrings);
  i18n.addResourceBundle('zh', 'candidate_list', zhStrings);


  const CLIndex = withTranslation(
    ['candidate_list', 'loris']
  )(CandidateListIndex);
  createRoot(
    document.getElementById('lorisworkspace')
  ).render(
    <CLIndex
      dataURL={`${loris.BaseURL}/candidate_list/?format=binary`}
      hasPermission={loris.userHasPermission}
      baseURL={loris.BaseURL}
      betaProfileLink={args['betaprofile']}
    />
  );
});
