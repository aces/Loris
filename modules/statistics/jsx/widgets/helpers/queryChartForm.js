import React, {useEffect, useState} from 'react';
import PropTypes from 'prop-types';
import {
  SelectElement,
  FormElement,
  ButtonElement,
  NumericRangeElement,
  DateRangeElement,
} from 'jsx/Form';
import {useTranslation} from 'react-i18next';

/**
 * QueryChartForm - a form used for statistics query to modify graphs/charts.
 *
 * @param  {object} props
 * @param {object} props.data
 * @param {boolean} props.showCandidateAge
 * @return {JSX.Element}
 */
const QueryChartForm = ({
  data = {},
  showCandidateAge = false,
  ...props
}) => {
  const [formDataObj, setFormDataObj] = useState({});
  const {t} = useTranslation();
  const [options, setOptions] = useState({
    projects: {},
    cohorts: {},
    sites: {},
    visits: {},
    participantStatus: {},
  });

  // Load options from props.data when rendered
  useEffect(
    () => {
      const json = data;
      if (json && Object.keys(json).length !== 0) {
        setOptions({
          projects: json['options']['projects'] || {},
          cohorts: json['options']['cohorts'] || {},
          sites: json['options']['sites'] || {},
          visits: json['options']['visits'] || {},
          participantStatus: json['options']['participantStatus'] || {},
        });
      }
    },
    [data]
  );

  const getCallbackData = (formData) => {
    const callbackData = {...formData};
    const dateRegistered = callbackData.dateRegistered || {};

    delete callbackData.dateRegistered;
    if ((dateRegistered.min || '') !== '') {
      callbackData.dateRegisteredStart = dateRegistered.min;
    } else {
      delete callbackData.dateRegisteredStart;
    }

    if ((dateRegistered.max || '') !== '') {
      callbackData.dateRegisteredEnd = dateRegistered.max;
    } else {
      delete callbackData.dateRegisteredEnd;
    }

    return callbackData;
  };

  /**
   * setFormData - Stores the value of the element in formDataObj state.
   *
   * @param {string} formElement - name of the form element
   * @param {string} value - value of the form element
   */

  const setFormData = (formElement, value) => {
    if (formElement === 'dateRegistered') {
      const min = value.min || '';
      const max = value.max || '';
      if ((min !== '' && min < '1900-01-01') ||
        (max !== '' && max < '1900-01-01')) {
        return;
      }

      const newFormData = {
        ...formDataObj,
        dateRegistered: value,
      };
      props.callback(getCallbackData(newFormData));
      setFormDataObj(newFormData);
      return;
    }

    let normalizedValue = value;
    if (formElement === 'candidateAge') {
      if ((normalizedValue.min || '') === '' &&
        (normalizedValue.max || '') === '') {
        normalizedValue = undefined;
      }
    } else if (!formElement.includes('date')) {
      normalizedValue = Array.isArray(value) ? value : [value];
      // Handle clear selection
      if (normalizedValue.includes('__clear__')) {
        normalizedValue = undefined;
      }
    }

    const newFormData = {
      ...formDataObj,
      [formElement]: normalizedValue,
    };
    if (
      (normalizedValue !== undefined
      || formDataObj[formElement] !== undefined)
      && !(formElement.includes('date') && value < '1900-01-01')
    ) {
      props.callback(newFormData);
      setFormDataObj(newFormData);
    }
  };

  const resetFilters = () => {
    setFormDataObj({});
  };

  const clearSelection = t('-- Clear Selection --', {ns: 'statistics'});
  return (
    <FormElement
      Module ={props.Module}
      name ={props.name}
      id ={props.id}
      onSubmit ={() => props.callback(getCallbackData(formDataObj))}
      method ='GET'
    >
      <div className ="filter-grid">
        {/* Project Section */}
        {Object.keys(data['options']['projects']).length > 0 && (
          <div>
            <label style ={{fontWeight: 'bold',
              marginBottom: '5px', display: 'block'}}>
              {t('Project', {ns: 'loris', count: 1})}</label>
            <SelectElement
              name ='selectedProjects'
              options ={{__clear__: clearSelection,
                ...options.projects}}
              multiple ={true}
              emptyOption ={false}
              value ={formDataObj['selectedProjects'] || []}
              onUserInput ={(name, value) => {
                setFormData(name, value);
              }}
              style ={{width: '100%', padding: '8px',
                borderRadius: '5px',
                border: '1px solid #ccc'}}
            />
          </div>
        )}

        {/* Cohort Section */}
        {Object.keys(data['options']['cohorts']).length > 0 && (
          <div>
            <label style ={{fontWeight: 'bold',
              marginBottom: '5px',
              display: 'block'}}>{t('Cohort', {ns: 'loris', count: 1})}</label>
            <SelectElement
              name ='selectedCohorts'
              options ={{__clear__: clearSelection,
                ...options.cohorts}}
              multiple ={true}
              emptyOption ={false}
              value ={formDataObj['selectedCohorts'] || []}
              onUserInput ={(name, value) => {
                setFormData(name, value);
              }}
              style ={{width: '100%', padding: '8px',
                borderRadius: '5px',
                border: '1px solid #ccc'}}
            />
          </div>
        )}

        {/* Site Section */}
        {Object.keys(data['options']['sites']).length > 0 && (
          <div>
            <label style ={{fontWeight: 'bold',
              marginBottom: '5px',
              display: 'block'}}>{t('Site', {ns: 'loris', count: 1})}</label>
            <SelectElement
              name ='selectedSites'
              options ={{__clear__: clearSelection, ...options.sites}}
              multiple ={true}
              emptyOption ={false}
              value ={formDataObj['selectedSites'] || []}
              onUserInput ={(name, value) => {
                setFormData(name, value);
              }}
              style ={{width: '100%', padding: '8px',
                borderRadius: '5px',
                border: '1px solid #ccc'}}
            />
          </div>
        )}

        {/* Visit Section */}
        {Object.keys(data['options']['visits']).length > 0 && (
          <div>
            <label style ={{fontWeight: 'bold',
              marginBottom: '5px',
              display: 'block'}}>{t('Visit Label', {ns: 'loris'})}</label>
            <SelectElement
              name ='selectedVisits'
              options ={{__clear__: clearSelection,
                ...options.visits}}
              multiple ={true}
              emptyOption ={false}
              pinnedOption ='__clear__'
              value ={formDataObj['selectedVisits'] || []}
              onUserInput ={(name, value) => {
                setFormData(name, value);
              }}
              style ={{width: '100%', padding: '8px',
                borderRadius: '5px',
                border: '1px solid #ccc'}}
            />
          </div>
        )}

        {/* Status Section */}
        {Object.keys(data['options']['participantStatus']).length > 0
        && (
          <div>
            <label style ={{fontWeight: 'bold',
              marginBottom: '5px',
              display: 'block'}}>
              {t('Participant Status', {ns: 'loris'})}
            </label>
            <SelectElement
              name ='selectedParticipantStatus'
              options ={{__clear__: clearSelection,
                ...options.participantStatus}}
              multiple ={true}
              emptyOption ={false}
              value ={formDataObj['selectedParticipantStatus'] || []}
              onUserInput ={(name, value) => {
                setFormData(name, value);
              }}
              style ={{width: '100%', padding: '8px',
                borderRadius: '5px',
                border: '1px solid #ccc'}}
            />
          </div>
        )}

        {/* Candidate Age Section */}
        {showCandidateAge && (
          <div>
            <NumericRangeElement
              name='candidateAge'
              id={`${props.id}_candidateAge`}
              value={formDataObj['candidateAge'] || {}}
              onUserInput={(name, value) => {
                setFormData(name, value);
              }}
              label={t('Candidate Age at Registration', {ns: 'statistics'})}
              minLabel={t('Range Start', {ns: 'statistics'})}
              maxLabel={t('Range End', {ns: 'statistics'})}
            />
          </div>
        )}

        {/* DateRegistered Section */}
        <div>
          <DateRangeElement
            name='dateRegistered'
            value={formDataObj['dateRegistered'] || {}}
            onUserInput={(name, value) => {
              setFormData(name, value);
            }}
            label={t('Date Registered', {ns: 'statistics'})}
            minLabel={t('Range Start', {ns: 'statistics'})}
            maxLabel={t('Range End', {ns: 'statistics'})}
            labelPlacementTop
          />
        </div>
      </div>

      {/* Buttons Section */}
      <div style ={{display: 'flex',
        justifyContent: 'center',
        marginTop: '20px'}}>
        <ButtonElement
          label={t('Clear Filters', {ns: 'loris'})}
          onUserInput ={resetFilters}
          buttonClass ='btn btn-sm btn-primary'
        />
      </div>
    </FormElement>
  );
};
QueryChartForm.propTypes = {
  data: PropTypes.object,
  callback: PropTypes.func,
  Module: PropTypes.string,
  name: PropTypes.string,
  id: PropTypes.string,
  showCandidateAge: PropTypes.bool,
};

export {
  QueryChartForm,
};
