import React, {useState} from 'react';
import {useTranslation} from 'react-i18next';
import {APIQueryField} from './types';
import {ButtonElement} from 'jsx/Form';
import {QueryGroup} from './querydef';
import {LoadedQuery} from './hooks/usequery';
import swal from 'sweetalert2';

/**
 * Next steps options for query navigation
 *
 * @param {object} props - React props
 * @param {APIQueryField[]} props.fields - The fields selected
 * @param {QueryGroup} props.filters - The filters selected
 * @param {string} props.page - The current page name
 * @param {function} props.changePage - A function to change the current page
 * @param {LoadedQuery|null} props.loadedQuery - The saved query that was loaded, if any
 * @returns {React.ReactElement} - The "Next Steps" menu
 */
function NextSteps(props: {
    fields: APIQueryField[]
    filters: QueryGroup,
    page: string,
    changePage: (newpage: string) => void,
    loadedQuery: LoadedQuery|null,
}) {
  const {t} = useTranslation('dataquery');
  const [expanded, setExpanded] = useState(true);
  const steps: React.ReactElement[] = [];


  const canRun = (props.fields && props.fields.length > 0);
  const fieldLabel = (props.fields && props.fields.length > 0)
    ? t('Modify Fields', {ns: 'dataquery'})
    : t('Choose Fields', {ns: 'dataquery'});
  const filterLabel = (props.filters && props.filters.group.length > 0)
    ? t('Modify Filters', {ns: 'dataquery'})
    : t('Add Filters', {ns: 'dataquery'});
  switch (props.page) {
  case 'Info':
    if (canRun) {
      // A previous query was loaded, it can be either
      // modified or run
      steps.push(<ButtonElement
        label={fieldLabel}
        columnSize='col-sm-12'
        key='fields'
        onUserInput={() => props.changePage('DefineFields')}
      />);
      steps.push(<ButtonElement
        label={filterLabel}
        columnSize='col-sm-12'
        key='filters'
        onUserInput={() => props.changePage('DefineFilters')}
      />);
      steps.push(<ButtonElement
        label={t('Run Query', {ns: 'dataquery'})}
        columnSize='col-sm-12'
        key='runquery'
        onUserInput={() => props.changePage('ViewData')}
      />);
    } else {
      // No query loaded, must define fields
      steps.push(<ButtonElement
        label={fieldLabel}
        columnSize='col-sm-12'
        key='fields'
        onUserInput={() => props.changePage('DefineFields')}
      />);
    }
    break;
  case 'DefineFields':
    steps.push(<ButtonElement
      label={filterLabel}
      columnSize='col-sm-12'
      key='filters'
      onUserInput={() => props.changePage('DefineFilters')}
    />);
    if (canRun) {
      steps.push(<ButtonElement
        label={t('Run Query', {ns: 'dataquery'})}
        columnSize='col-sm-12'
        key='runquery'
        onUserInput={() => props.changePage('ViewData')}
      />);
    }
    break;
  case 'DefineFilters':
    if (canRun) {
      steps.push(<ButtonElement
        label={t('Run Query', {ns: 'dataquery'})}
        key='runquery'
        columnSize='col-sm-12'
        onUserInput={() => props.changePage('ViewData')}
      />);
    }
    steps.push(<ButtonElement
      label={fieldLabel}
      key='fields'
      columnSize='col-sm-12'
      onUserInput={() => props.changePage('DefineFields')}
    />);
    break;
  case 'ViewData':
    steps.push(<ButtonElement
      label={fieldLabel}
      key='fields'
      columnSize='col-sm-12'
      onUserInput={() => props.changePage('DefineFields')}
    />);
    steps.push(<ButtonElement
      label={filterLabel}
      key='filters'
      columnSize='col-sm-12'
      onUserInput={() => props.changePage('DefineFilters')}
    />);
    break;
  }

  let loadedInfo: React.ReactElement|null = null;
  if (props.loadedQuery) {
    const loadedQuery = props.loadedQuery;
    /**
     * Confirm with the user, then discard the changes.
     */
    const confirmDiscard = () => {
      swal.fire({
        title: t('Discard your changes?', {ns: 'dataquery'}),
        type: 'warning',
        showCancelButton: true,
        confirmButtonText: t('Discard changes', {ns: 'dataquery'}),
        cancelButtonText: t('Cancel', {ns: 'loris'}),
      }).then((result) => result.value && loadedQuery.discardChanges());
    };
    loadedInfo = <div style={{
      display: 'flex',
      alignItems: 'center',
      justifyContent: 'center',
      gap: '1rem',
    }}>
      <span style={{paddingBottom: '15px'}}>
        {loadedQuery.name
          ? t('Loaded query: {{name}}', {ns: 'dataquery',
            name: loadedQuery.name})
          : t('Loaded an unnamed query', {ns: 'dataquery'})}
        {loadedQuery.edited
          ? <i> {t('(edited)', {ns: 'dataquery'})}</i>
          : null}
      </span>
      {loadedQuery.edited
        ? <ButtonElement
          label={t('Discard changes', {ns: 'dataquery'})}
          buttonClass='btn btn-default'
          columnSize='col-sm-12'
          onUserInput={confirmDiscard}
        />
        : null}
    </div>;
  }

  const expandIcon = <i
    style={{
      fontSize: '2em',
      rotate: expanded ? '270deg' : '90deg',
      color: '#064785',
    }}
    className='fas fa-chevron-left'
  ></i>;
  const style = expanded ? {
    background: 'white',
    padding: '1rem 2rem',
    width: '100%',
  } : {
    display: 'hidden',
    padding: '0rem 2rem',
    height: '0px',
    width: '100%',
  };

  return (
    <div style={{
      position: 'fixed',
      bottom: 0,
      right: 0,
      border: '1px solid black',
      // Fix the height size so it doesn't move when
      // expanded or collapsed
      // Make sure we're on top of the footer
      zIndex: 300,
      backgroundColor: '#fff',
    }}>
      <div
        style={{display: 'flex',
          alignItems: 'center',
          justifyContent: 'center',
          gap: '16px',
          padding: expanded ? '16px 3rem 8px' : '16px 3rem',
          cursor: 'pointer',
        }}
        onClick={() => setExpanded(!expanded)}
      >
        <h3 style={{margin: '0'}}>{t('Next Steps', {ns: 'dataquery'})}</h3>
        {expandIcon}</div>
      <div style={{
        display: 'flex',
        alignItems: 'stretch',
      }}>
        <div style={style}>
          {loadedInfo}
          <div style={{display: 'flex', justifyContent: 'center', gap: '1rem'}}>
            {steps}
          </div>
        </div>

      </div>
    </div>
  );
}

export default NextSteps;
